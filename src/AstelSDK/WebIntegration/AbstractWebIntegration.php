<?php

namespace AstelSDK\WebIntegration;

use AstelSDK\AstelContext;
use AstelSDK\EmulatedSession;
use AstelSDK\Utils\Singleton;
use AstelSDK\Utils\EncryptData;

// Properties are set on the fly; read as a comment by PHP 7.4 (dynamic properties deprecated since PHP 8.2).
#[\AllowDynamicProperties]
abstract class AbstractWebIntegration extends Singleton {

	public function __construct() {
		$this->context = AstelContext::getInstance();
	}

	/**
	 * Trusted context (partner_user_id, username, pos, prefill), produced server side and signed (HMAC-SHA256)
	 * with the secret shared with the backend (AstelContext::setSigningKey()). It is issued for the partner of the
	 * context (AstelContext::setPartnerId()), which the backend then accepts as partner override.
	 * Returns [] when there is no signing key or nothing trusted to send, else ['ctx' => ..., 'sig' => ...].
	 *
	 * @param array $extra trusted values chosen server side (pos, prefill)
	 * @return array
	 */
	protected function getSignedTrustedContext(array $extra = []) {
		$secret = $this->context->getSigningKey();
		if (empty($secret)) {
			return [];
		}
		$trusted = [];
		if (!empty($this->context->getPartnerUserId())) {
			$trusted['partner_user_id'] = $this->context->getPartnerUserId();
		}
		if (!empty($this->context->getPartnerUsername())) {
			$trusted['username'] = $this->context->getPartnerUsername();
		}
		foreach (['pos', 'prefill'] as $key) {
			if (!empty($extra[$key])) {
				$trusted[$key] = $extra[$key];
			}
		}
		if (empty($trusted)) {
			return [];
		}
		$trusted['partner_id'] = $this->context->getPartnerId();

		return EncryptData::signContext($trusted, $secret);
	}

	public function txtToDisplayNoCookieTechnicalIssue() {
		//		$noTraceTxt = [
		//			'EN' => 'Due to a technical constraint, to display the content of this page, you must accept cookies.',
		//			'FR' => 'Du à une contrainte technique, pour afficher le contenu de cette page, vous devez accepter les cookies.',
		//			'NL' => 'Als gevolg van een technische beperking moet u, om de inhoud van deze pagina weer te geven, cookies accepteren.',
		//			'DE' => 'Aufgrund einer technischen Beschränkung müssen Sie Cookies akzeptieren, um den Inhalt dieser Seite anzuzeigen.'
		//		];
		//		$toDisplay = '';
		// TODO refactor
		// keep execting this method as it set a default cookieconsent_status cookie
		EmulatedSession::isNavigatorAcceptingCookies();
		//		if (!EmulatedSession::isNavigatorAcceptingCookies()) {
		//			$toDisplay = '<h2 style="color:blue;">' . $noTraceTxt[$this->context->getLanguage()] . '</h2>';
		//		}
		return '';
	}

	/**
	 * Get list of CSS to include
	 * Can give an array scripts urls as strings (no defer)
	 * or an array of [ 'src' => ..., 'defer' => true/false ]
	 */
	public function getJS($defer = false) {
		$out = '';
		$jsList = $this->getJSList($defer);
		foreach ($jsList as $js) {
			if (is_array($js)) {
				$src = $js['src'];
				$deferAttr = !empty($js['defer']) ? ' defer' : '';
				$out .= '<script src="' . $src . '"' . $deferAttr . '></script>';
			} else {
				// BC: string means no defer
				$out .= '<script src="' . $js . '"></script>';
			}
		}
		return $out;
	}

	public function getPageURL() {
		$protocol = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? $_SERVER['REQUEST_SCHEME'] ?? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
		$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
		$uri = $_SERVER['REQUEST_URI'] ?? '/';
		return $protocol . '://' . $host . $uri;
	}
}
