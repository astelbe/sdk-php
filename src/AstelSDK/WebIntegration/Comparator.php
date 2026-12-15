<?php

namespace AstelSDK\WebIntegration;

use AstelSDK\Utils\URL;
use AstelSDK\Utils\EncryptData;
use AstelShared\Typeahead;

class Comparator extends AbstractWebIntegration {

	/**
	 * #4166 Comparator URL params, one format for every language, in this order:
	 * ?internet=medium&mobile=moderate,heavy&tv=none&landline=none&postal_code=1400&is_student=false&sort=price
	 * A missing service is 'none', a missing sort is 'quality', a missing is_student is 'false'.
	 * The previous format (?internet=3&mobile=1&mobile_regular_qt=1&fixe=2&order_type=2...) is still read.
	 */
	const URL_USAGES = [
		'internet' => ['light' => 'SMALL', 'medium' => 'MEDIUM', 'heavy' => 'HEAVY'],
		'tv' => ['decoder' => 'WITH_DECODER', 'app' => 'FROM_APPLICATION'],
		'landline' => ['off_peak' => 'MEDIUM', 'anytime' => 'HEAVY', 'international' => 'HEAVYINT'],
	];
	// Usage used when the service is chosen without usage (previous format, ie. ?tv=1)
	const URL_DEFAULT_USAGES = ['internet' => 'medium', 'tv' => 'decoder', 'landline' => 'off_peak'];
	// URL param => comparator play (is_<play>, <play>_usage)
	const URL_PLAYS = ['internet' => 'internet', 'tv' => 'tv', 'landline' => 'fix'];
	const URL_MOBILE_USAGES = [
		'light' => 'mobile_small_qt',
		'moderate' => 'mobile_regular_qt',
		'heavy' => 'mobile_heavy_qt',
		'intensive' => 'mobile_heavy_int_qt',
	];
	const URL_MOBILE_MAX = 10;
	const URL_SORTS = ['price' => 0, 'quality' => 1, 'best_value' => 2, 'activation_speed' => 3, 'discount' => 4];
	const URL_DEFAULT_SORT = 'quality';
	const URL_NONE = 'none';

	public function getCSSList($allRequired = true) {
		$cssList = [];

		if ($allRequired) {
			$cssList[] = 'https://cdn' . $this->context->getEnv() . '.astel.be/libs/bootstrap/4.3.1/css/bootstrap.min.css';
			$cssList[] = 'https://cdn' . $this->context->getEnv() . '.astel.be/libs/font-awesome/4.7.0/css/font-awesome.min.css';
		}
		$cssList[] = 'https://compare' . $this->context->getEnv() . '.astel.be/css/compare/comparator.css?v=' . $this->context->getVersion();

		return $cssList;
	}

	public function getJSList($defer = false) {
		$Typeahead = Typeahead::getInstance();
		$typeahead_js = $Typeahead->getJsList(true); // Get typeahead js, with defer true

		$comparator_js = [
			// Example: astelContentInjector.js is required immediately, inject.js can be deferred
			// On homepage, can be defer, but not in comparator pages
			[
				'src' => 'https://files' . $this->context->getEnv() . '.astel.be/DJs/astelContentInjector.js?v=' . $this->context->getVersion(),
				'defer' => $defer
			],
			[
				'src' => 'https://compare' . $this->context->getEnv() . '.astel.be/comparator/inject.js?v=' . $this->context->getVersion(),
				'defer' => $defer
			],
		];
		// Merge: keep BC for typeahead_js (strings), but allow array for comparator_js
		return array_merge($typeahead_js, $comparator_js);
	}

	public function getCSS($allRequired = true) {
		$out = '';
		$cssList = $this->getCSSList($allRequired);
		foreach ($cssList as $css) {
			$out .= '<link rel="stylesheet" href="' . $css . '">';
		}

		return $out;
	}


	/**
	 * Prepare script for comparator display
	 * If $useDefer = true, will prepare inline script to be used with defer loading of comparator script
	 * (in astel.js, the script is then loaded with getAstelComparator)
	 * If $useDefer = false, will prepare regular script to load comparator directly
	 */
	public function getScriptLoadComparator($seoData = null, $encryptionKey = null, $useDefer = false) {
		global $_GET;

		// Get the encryption key from the context if it is not provided
		if (!$encryptionKey) {
			$encryptionKey = $this->context->getEncryptionKey();
		}

		$getParams = $this->getComparatorParamsFromGET();

		if (isset($_GET['is_static_display'])) {
			$getParams['is_static_display'] = $_GET['is_static_display'];
		}
		if (isset($_GET['username'])) {
			$getParams['username'] = $_GET['username'];
		}

		if (isset($_GET['partnerID'])) {
			$getParams['partnerID'] = $_GET['partnerID'];
		}

		$getParams['page_title'] = $seoData['title'] ?? null;
		$getParams['page_description'] = $seoData['description'] ?? null;

		$paramsURL = $this->getParamsUrl($getParams, $encryptionKey);


		$script = '';
		if ($useDefer) {
			// Use defer to load comparator script
			// In astel.js, the script is then loaded with getAstelComparator. Inline script does not work with defer
			$script = '<script>
				var comparator_paramsURL = "' . $paramsURL . '";
				var comparator_language = "' . $this->context->getLanguage() . '";
			</script>';
		} else {
			// Regular script loading, i.e for partner integration
			$script = '<script>
				getAstelComparator("comparatorDiv", "' . $this->context->getLanguage() . '", "' . $paramsURL . '");
			</script>';
		}
		return $script;
	}

	/**
	 * Convert the comparator GET params of the current page URL (?internet=3&mobile=1&order_type=2...)
	 * into the params understood by the comparator (is_internet, internet_usage, order_type...).
	 * Also used by the website to render the comparator results server side from the same URL.
	 * Be aware that $_GET param names are not the same in comparator scripts
	 *
	 * @return array
	 */
	public function getComparatorParamsFromGET() {
		global $_GET;

		if (self::isURLFormat($_GET)) {
			return self::getComparatorParamsFromURLParams($_GET);
		}

		// Previous format, still read for the existing links (articles, e-mails, bookmarks)
		$getParams = [];

		$defaultGET = [
			'mobile' => 0,
			'fixe' => 0,
			'internet' => 0,
			'tv' => 0,
			'illimite' => 0,
			'3g' => 0,
			'type' => 'fix',
			'code_postal' => '',
			'order_type' => 2,
			'usage' => 1,
			'is_student' => 0,
		];
		if (!empty($_GET)) {
			$_GET = array_merge($defaultGET, $_GET);
		}

		// Postal code : accept 'code_postal', 'postal_code' or 'postal_code_id' if id is given
		if (isset($_GET['code_postal']) && $_GET['code_postal'] !== '') {
			$getParams['postal_code'] = $_GET['code_postal'];
		}
		if (isset($_GET['postal_code']) && $_GET['postal_code'] !== '') {
			$getParams['postal_code'] = $_GET['postal_code'];
		}
		if (isset($_GET['postal_code_id']) && $_GET['postal_code_id'] !== '') {
			$getParams['postal_code_id'] = $_GET['postal_code_id'];
		}

		// Mobile
		if (isset($_GET['mobile']) && $_GET['mobile'] !== '') {
			$is_mobile = (int)$_GET['mobile'];
			$getParams['is_mobile'] = 0;
			if ($is_mobile == 1) {
				$getParams['is_mobile'] = 1;
				if (isset($_GET['mobile_small_qt']) && $_GET['mobile_small_qt'] >= 0) {
					$getParams['mobile_small_qt'] = (int)$_GET['mobile_small_qt'];
				}
				if (isset($_GET['mobile_regular_qt']) && $_GET['mobile_regular_qt'] >= 0) {
					$getParams['mobile_regular_qt'] = (int)$_GET['mobile_regular_qt'];
				}
				if (isset($_GET['mobile_heavy_qt']) && $_GET['mobile_heavy_qt'] >= 0) {
					$getParams['mobile_heavy_qt'] = (int)$_GET['mobile_heavy_qt'];
				}
				if (isset($_GET['mobile_heavy_int_qt']) && $_GET['mobile_heavy_int_qt'] >= 0) {
					$getParams['mobile_heavy_int_qt'] = (int)$_GET['mobile_heavy_int_qt'];
				}
			}
		}
		// Fix
		// Can use 'fixe' or 'fix'. Comp V2 code send url with 'fix'
		$is_fix = !empty($_GET['fixe']) ? $_GET['fixe'] : (!empty($_GET['fix']) ? $_GET['fix'] : false);
		$is_fix = (int)$is_fix;
		if ($is_fix !== false) {
			$getParams['is_fix'] = 0;
			if ($is_fix > 0) {
				$getParams['is_fix'] = 1;
				switch ($is_fix) {
					case 2:
						$getParams['fix_usage'] = 'MEDIUM';
						break;
					case 3:
						$getParams['fix_usage'] = 'HEAVY';
						break;
					case 4:
						$getParams['fix_usage'] = 'HEAVYINT';
						break;
				}
			}
		}

		// Internet
		if (isset($_GET['internet']) && $_GET['internet'] !== '') {
			$is_internet = (int)$_GET['internet'];
			$getParams['is_internet'] = 0;
			if ($is_internet > 0) {
				$getParams['is_internet'] = 1;
				switch ($is_internet) {
					case 2:
						$getParams['internet_usage'] = 'SMALL';
						break;
					case 3:
						$getParams['internet_usage'] = 'MEDIUM';
						break;
					case 4:
						$getParams['internet_usage'] = 'HEAVY';
						break;
				}
			}
		}

		// Tv
		if (isset($_GET['tv']) && $_GET['tv'] !== '') {
			$is_tv = (int)$_GET['tv'];
			$getParams['is_tv'] = 0;
			if ($is_tv > 0) {
				$getParams['is_tv'] = 1;
				switch ($is_tv) {
					case 2:
						$getParams['tv_usage'] = 'WITH_DECODER';
						break;
					case 3:
						$getParams['tv_usage'] = 'FROM_APPLICATION';
						break;
				}
			}
		}

		// Order by
		if (isset($_GET['order_type']) && $_GET['order_type'] !== '' && is_numeric($_GET['order_type'])) {
			// 0 = order by price
			// 1 = order by quality
			// 2 = order by quality/price
			// 3 = order by delay
			// 4 = order by savings
			$order_type = (int)$_GET['order_type'];
			$getParams['order_type'] = $order_type;
		}

		// Is student filter
		if (isset($_GET['is_student']) && $_GET['is_student'] !== '' && is_numeric($_GET['is_student'])) {
			$isStudent = (int)$_GET['is_student'];
			$getParams['is_student'] = $isStudent;
		}

		return $getParams;
	}

	/**
	 * #4166 Are these GET params in the current URL format (?internet=medium&landline=none&sort=price...)?
	 * The previous format uses numbers (?internet=3&mobile=1&fixe=2&order_type=2...)
	 *
	 * @param array $get
	 *
	 * @return bool
	 */
	public static function isURLFormat($get) {
		if (!is_array($get)) {
			return false;
		}
		if (isset($get['landline']) || isset($get['sort'])) {
			return true;
		}
		foreach (['internet', 'tv', 'mobile'] as $param) {
			if (isset($get[$param]) && is_string($get[$param]) && $get[$param] !== '' && !is_numeric($get[$param])) {
				return true;
			}
		}

		return false;
	}

	/**
	 * #4166 Convert comparator URL params (current format) into the params understood by the comparator
	 * (is_internet, internet_usage, mobile_*_qt, order_type, postal_code, is_student...).
	 * Unknown values are ignored, a missing service is not compared.
	 *
	 * @param array $get
	 *
	 * @return array
	 */
	public static function getComparatorParamsFromURLParams($get) {
		$params = [];
		foreach (self::URL_PLAYS as $param => $play) {
			$value = self::getURLValue($get, $param);
			$params['is_' . $play] = 0;
			if (isset(self::URL_USAGES[$param][$value])) {
				$params['is_' . $play] = 1;
				$params[$play . '_usage'] = self::URL_USAGES[$param][$value];
			}
		}

		// Mobile: one usage per GSM (?mobile=moderate,moderate,heavy), at most URL_MOBILE_MAX GSM
		$params['is_mobile'] = 0;
		$quantities = array_fill_keys(array_values(self::URL_MOBILE_USAGES), 0);
		$count = 0;
		foreach (explode(',', self::getURLValue($get, 'mobile')) as $usage) {
			$usage = trim($usage);
			if (isset(self::URL_MOBILE_USAGES[$usage]) && $count < self::URL_MOBILE_MAX) {
				$quantities[self::URL_MOBILE_USAGES[$usage]]++;
				$count++;
			}
		}
		if ($count > 0) {
			$params['is_mobile'] = 1;
			$params = array_merge($params, $quantities);
		}

		$sort = self::getURLValue($get, 'sort');
		$params['order_type'] = self::URL_SORTS[isset(self::URL_SORTS[$sort]) ? $sort : self::URL_DEFAULT_SORT];

		$postalCode = str_replace(' ', '', self::getURLValue($get, 'postal_code'));
		if (strlen($postalCode) === 4 && ctype_digit($postalCode)) {
			$params['postal_code'] = $postalCode;
		}

		$params['is_student'] = in_array(self::getURLValue($get, 'is_student'), ['true', '1', 'on'], true) ? 1 : 0;

		return $params;
	}

	/**
	 * #4166 URL params of a comparison, in the current format and in the expected order.
	 *
	 * @param array $params Comparator params (is_internet, internet_usage, is_mobile, mobile_*_qt, order_type, is_student...)
	 * @param string|null $postalCode Postal code (ie. 1400), not the postal code id
	 *
	 * @return array ['internet' => 'medium', 'mobile' => 'moderate,heavy', 'tv' => 'none', 'landline' => 'none', 'postal_code' => '1400', 'is_student' => 'false', 'sort' => 'quality']
	 */
	public static function getURLParams($params, $postalCode = null) {
		$get = [];
		foreach (['internet', 'mobile', 'tv', 'landline'] as $param) {
			$get[$param] = self::URL_NONE;
			if ($param === 'mobile') {
				if (!empty($params['is_mobile'])) {
					$mobiles = [];
					foreach (self::URL_MOBILE_USAGES as $usage => $qtKey) {
						$qt = isset($params[$qtKey]) ? (int)$params[$qtKey] : 0;
						for ($i = 0; $i < $qt && count($mobiles) < self::URL_MOBILE_MAX; $i++) {
							$mobiles[] = $usage;
						}
					}
					if (!empty($mobiles)) {
						$get['mobile'] = implode(',', $mobiles);
					}
				}
				continue;
			}
			$play = self::URL_PLAYS[$param];
			if (!empty($params['is_' . $play])) {
				$usage = isset($params[$play . '_usage']) ? array_search($params[$play . '_usage'], self::URL_USAGES[$param], true) : false;
				$get[$param] = $usage !== false ? $usage : self::URL_DEFAULT_USAGES[$param];
			}
		}
		if (!empty($postalCode)) {
			$get['postal_code'] = (string)$postalCode;
		}
		$isStudent = isset($params['is_student']) ? strtoupper((string)$params['is_student']) : '';
		$get['is_student'] = in_array($isStudent, ['1', 'ON', 'TRUE'], true) ? 'true' : 'false';
		$sort = isset($params['order_type']) ? array_search((int)$params['order_type'], self::URL_SORTS, true) : false;
		$get['sort'] = $sort !== false ? $sort : self::URL_DEFAULT_SORT;

		return $get;
	}

	private static function getURLValue($get, $param) {
		return isset($get[$param]) && is_string($get[$param]) ? strtolower(trim($get[$param])) : '';
	}

	/**
	 * Prepare script for the standalone parameter bar display (no results, only the bar)
	 *
	 * @param string|null $encryptionKey
	 * @param array $options
	 *    'external_list' (bool) The results list is rendered by the website itself (server side) instead of the comparator engine.
	 *        The bar is then initialised with the comparator GET params of the page URL, and on submit it updates
	 *        the page URL (history.pushState) and reloads the website results list fragment, without page reload.
	 *    'defer' (bool) Prepare inline vars to be used with defer loading of comparator script
	 *        (in astel.js, the bar is then loaded with getAstelStandaloneParameterBar)
	 *
	 * @return string
	 */
	public function getScriptLoadComparatorParameterBar($encryptionKey = null, $options = []) {
		if (!$encryptionKey) {
			$encryptionKey = $this->context->getEncryptionKey();
		}
		$getParams = null;
		if (!empty($options['external_list'])) {
			$getParams = $this->getComparatorParamsFromGET();
			$getParams['external_list'] = 1;
			if (isset($_GET['partnerID'])) {
				$getParams['partnerID'] = $_GET['partnerID'];
			}
		}
		$paramsURL = $this->getParamsUrl($getParams, $encryptionKey);

		if (!empty($options['defer'])) {
			return '<script>
				var comparatorBar_paramsURL = "' . $paramsURL . '";
				var comparatorBar_language = "' . $this->context->getLanguage() . '";
			</script>';
		}

		return '<script>
			// Make sure script works when navigating back to the page
			var comparatorBarIsLoaded = false;
			
			// Ensure script is loaded even when navigating back to the page
			window.addEventListener("pageshow", function(event) {
				// FIX: Hide loader and reset state when returning via back/forward
				var loader = document.getElementById("ajaxLoader");
				if (loader) {
					loader.style.display = "none";
				}
				isLoading = false;
				
				getAstelStandaloneParameterBar("comparatorDiv", "' . $this->context->getLanguage() . '", "' . $paramsURL . '");
				comparatorBarIsLoaded = true;
			});

			// Ensure script is loaded if event pageshow is not supported
			if (!comparatorBarIsLoaded) {
				getAstelStandaloneParameterBar("comparatorDiv", "' . $this->context->getLanguage() . '", "' . $paramsURL . '");
			}
		</script>';
	}

	private function getParamsUrl($getParams = [], $encryptionKey = null) {
		$getParams['page_url'] = $this->getPageURL();
		$is_professional = ($this->context->getisPrivate() === 1 || $this->context->getisPrivate() === true || $this->context->getisPrivate() === null) ? 0 : 1;
		$getParams['is_professional'] = $is_professional;
		$getParams['session_id'] = $this->context->getSessionID();
		// partner portal: the logged in partner (and its user / discount code) is sent signed, so that the backend
		// accepts it as partner override (else it falls back to the partner configured for the domain)
		$getParams = array_merge($getParams, $this->getSignedTrustedContext());
		$getParamsStr = json_encode($getParams);
		$encryptedGetParams = EncryptData::encrypt($getParamsStr, $encryptionKey);
		return $encryptedGetParams;
	}

	/**
	 * HTML to display in body, where comparator will be loaded
	 */
	public function getBodyLoadHtml() {
		return '<div id="comparatorDiv">
				<div class="loadingImg text-center" style="height:80vh;">
					<div class="spinner-border text-blue" style="width: 5rem; height: 5rem;margin-top:3rem;" role="status">
						<span class="sr-only">Loading...</span>
					</div>
					' . $this->txtToDisplayNoCookieTechnicalIssue() . '
				</div>
			</div>';
	}
}
