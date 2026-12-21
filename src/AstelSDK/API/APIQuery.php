<?php

namespace AstelSDK\API;

use CakeUtility\Hash;
use AstelSDK\AstelContext;
use AstelSDK\Exception\DataException;
use AstelSDK\Utils\URL;

// Properties are set on the fly; read as a comment by PHP 7.4 (dynamic properties deprecated since PHP 8.2).
#[\AllowDynamicProperties]
class APIQuery {
	protected $lastCallStatus = [];
	protected $apiParticle = 'api';
	protected $lastUrl = '';
	protected $lastPostData = [];
	protected $lastReturnedData;
	protected $ch;
	protected $url = '';
	protected $urlParams = '';
	protected $postParams = [];
	protected $headers = [];
	protected $Cacher = null;
	protected $cacheTTL = null;
	
	protected $method = self::HTTP_GET;
	
	const RETURN_CONTENT = 2;
	const HTTP_GET = 'GET';
	const HTTP_POST = 'POST';
	const HTTP_PATCH = 'PATCH';
	const HTTP_DELETE = 'DELETE';
	
	public function __construct($apiParticle, $Cacher = null, $cacheTTL = null) {
		$this->apiParticle = $apiParticle;
		$this->context = AstelContext::getInstance();
		$this->Cacher = $Cacher;
		if ($this->Cacher !== null && is_object($this->Cacher)) {
			$this->cacheActive = true;
		}
		$this->cacheTTL = $cacheTTL;
	}
	
	public function isCacheActive() {
		// We write DATA, no cache for that
		if ($this->method === self::HTTP_DELETE || $this->method === self::HTTP_POST || $this->method === self::HTTP_PATCH) {
			return false;
		}
		
		// Method is GET, we can use cache
		return $this->cacheActive;
	}
	
	public function getCacher() {
		return $this->Cacher;
	}
	
	public function getLastCallStatus() {
		return $this->lastCallStatus;
	}
	
	public function modelName() {
		return strtolower(get_class($this));
	}
	
	/**
	 * @param      $url
	 * @param      $params
	 * @param bool $is_filter
	 *
	 * Can compile params or param filters
	 * if is_filter = true, transform array(brand_id => 3) into filters[brand_id]=3, as specified in API V2
	 *     documentation
	 *
	 * @return $url string
	 */
	public function addGETParams(array $params) {
		$this->urlParams = URL::arrayToGetParamString($params);
		
		return $this->urlParams;
	}
	
	public function addPOSTParams(array $params) {
		$this->postParams = array_merge($this->postParams, $params);
		$this->setHTTPMethod(self::HTTP_POST);
	}
	
	public function addPATCHParams(array $params) {
		$this->postParams = array_merge($this->postParams, $params);
		$this->setHTTPMethod(self::HTTP_PATCH);
	}
	
	public function setHTTPMethod($method = self::HTTP_GET) {
		$this->method = $method;
	}
	
	public function setUrl($url) {
		$this->url = $url;
	}
	
	public function setCurlPost() {
		$this->lastPostData = $this->postParams;
		curl_setopt($this->ch, CURLOPT_POST, true);
		curl_setopt($this->ch, CURLOPT_POSTFIELDS, http_build_query($this->postParams));
	}
	
	public function setCurlPatch() {
		$this->lastPostData = $this->postParams;
        curl_setopt($this->ch, CURLOPT_CUSTOMREQUEST, "PATCH");
		curl_setopt($this->ch, CURLOPT_POSTFIELDS, http_build_query($this->postParams));
	}
	
	protected function setCurlDelete() {
		curl_setopt($this->ch, CURLOPT_CUSTOMREQUEST, "DELETE");
	}
	
	public function addHeader(array $headers) {
		$this->headers = Hash::merge($this->headers, $headers);
		
		return $this->headers;
	}
	
	protected function init() {
		$this->ch = curl_init();
		//curl_setopt($this->ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2_0);
		curl_setopt($this->ch, CURLOPT_HTTPHEADER, $this->headers);
		curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($this->ch, CURLOPT_VERBOSE, 0);
		curl_setopt($this->ch, CURLOPT_HEADER, 1);
		// Empty string = send Accept-Encoding with every encoding this curl supports (gzip, deflate...):
		// API Gateway then compresses the JSON (~80-90% less data transfer) and curl decodes it transparently.
		curl_setopt($this->ch, CURLOPT_ENCODING, '');
		curl_setopt($this->ch, CURLOPT_URL, $this->lastUrl);
	}
	
	protected function preInitHeaders() {
		$defaultHeaders = [
			'Cache-Control: no-cache',
			'x-api-key: ' . $this->context->getPartnerToken(),
		];
		
		return $this->addHeader($defaultHeaders);
	}
	
	protected function preInitSetUrl() {
		$this->lastUrl = 'https://' . $this->apiParticle . $this->context->getEnv() . '.astel.be/' . $this->url . $this->urlParams;
	}
	
	/**
	 * @param null $return_type
	 *
	 * @return APIResponse|bool|mixed
	 * @throws \AstelSDK\Exception\ValidationErrorException
	 * @throws \Exception
	 */
	/**
	 * Endpoint part of the cache key (#4319), ie 'v2_00_news_article' for v2_00/news/article/123?x=y.
	 * Lets the backend clear the cache of a single endpoint (CRM > System > partial Redis cache, type SPIP_NEWS:
	 * astelv1_z_query_exec_v2_00_news_*) without touching the other API responses.
	 *
	 * @return string
	 */
	protected function getCacheKeyEndpoint() {
		$path = strtok((string)$this->url, '?');
		$segments = [];
		foreach (explode('/', strtolower($path)) as $segment) {
			$segment = preg_replace('/[^a-z0-9_]+/', '_', $segment);
			// ids are not part of the endpoint
			if ($segment === '' || $segment === '_' || ctype_digit($segment)) {
				continue;
			}
			$segments[] = $segment;
			if (count($segments) === 3) {
				break;
			}
		}

		return empty($segments) ? 'other' : implode('_', $segments);
	}

	public function exec($return_type = null) {
		$this->preInitHeaders();
		$this->preInitSetUrl();
		if ($this->isCacheActive()) {
			$paramsForCacheKey = ['lastURL' => $this->lastUrl, 'postParams' => $this->postParams, 'method' => $this->method, 'headers' => $this->headers, 'return_type' => $return_type];
			$cacheKey = $this->getCacher()->uKey('query_exec_' . $this->getCacheKeyEndpoint(), $paramsForCacheKey);
			$result = $this->getCacher()->get($cacheKey);
			if (null !== $result && !empty($result)) {
				$responseObject = new APIResponse();
				$responseObject->jsonUnSerialize($result); // retrieve the APIResponse object previously serialized into json
				
				$this->lastReturnedData = $responseObject->getResultData(); // TODO handle data raw
				
				return $responseObject;
			}
		}
		try {
			$result = new APIResponse();
			$this->init();
			
			if ($this->method === self::HTTP_GET) {
				// we already set params with setCurlUrl()
			} elseif ($this->method === self::HTTP_POST) {
				$this->setCurlPost();
			} elseif ($this->method === self::HTTP_PATCH) {
				$this->setCurlPatch();
			} elseif ($this->method === self::HTTP_DELETE) {
				$this->setCurlDelete();
			}
			$result = $this->exec_process($return_type, $result);
			if ($this->isCacheActive()) {
				if ($result->getHttpCode() === 200 || $result->getHttpCode() === 204) {
					// We don't cache 4xx and 5xx errors !
					// uncomment this for having a trace every cache write
					//debug('Caching - ' . $this->cacheTTL . 's - ' . $cacheKey);
					$this->getCacher()->add($cacheKey, $result, $this->cacheTTL);
				}
			}
		} catch (\Exception $e) {
			$context = [
				'lastURL' => $this->lastUrl,
				'method' => $this->method,
				'postParams' => $this->lastPostData,
				'headers' => $this->headers,
				'message' => $e->getMessage(),
			];
			if ($this->lastReturnedData !== null) {
				$context['returned_content'] = $this->lastReturnedData;
			}
			$this->context->log($e->getMessage(), 'fatal', $context); // Silent logging
			
			if ($this->context->isDebug()) {
				throw $e; // Hard errors
			}
		}
		
		return $result;
	}
	
	/**
	 * @param $return_type
	 *
	 * @return bool|mixed
	 * @throws DataException
	 */
	public function exec_process($return_type, APIResponse $result) {
		$output = curl_exec($this->ch);
		
		$header_size = curl_getinfo($this->ch, CURLINFO_HEADER_SIZE);
		$header = substr($output, 0, $header_size);
		$result->setHeader($header);
		$body = substr($output, $header_size);
		
		$http_status = curl_getinfo($this->ch, CURLINFO_HTTP_CODE);
		$result->setHttpCode($http_status);
		$curl_errno = curl_errno($this->ch);
		$curl_error = curl_error($this->ch);
		curl_close($this->ch);
		
		$returnArray = null;
		if ($output === false || $curl_errno > 0) {
			throw new DataException('An error occurred when accessing internally the data. Error Curl (' .
				$curl_errno . '): ' . $curl_error, 500);
		} else {
			if ($http_status !== 200 && $http_status !== 204 && $http_status !== 400) {
				$result->setResultSuccessLevel(APIResponse::RESULT_FAILURE);
				$result->setResultDataRaw($body);
				
				return $result;
			} else {
				if ($http_status === 204) {
					$result->setResultSuccessLevel(APIResponse::RESULT_SUCESS);
					$result->setResultDataArray([]);
					
					return $result;
				} else {
					$this->lastReturnedData = $body;
					
					if ($http_status === 400) {
						$result->setResultSuccessLevel(APIResponse::RESULT_VALIDATION_ERROR);
					} else {
						$result->setResultSuccessLevel(APIResponse::RESULT_SUCESS);
					}
					if ($return_type === self::RETURN_CONTENT) {
						// Return directly the content
						$result->setResultDataRaw($body);
						
						return $result;
					} else {
						$result->setResultDataJson($body);
					}
					
				}
			}
		}
		$this->lastReturnedData = $result->getResultData();
		
		return $result;
	}
	
}
