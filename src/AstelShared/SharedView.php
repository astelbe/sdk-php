<?php

namespace AstelShared;

use AstelSDK\Utils\Singleton;
use AstelSDK\Model\Product;
use CakeUtility\Hash;
use AstelSDK\AstelContext;
use AstelShared\Translate\Translate;
use AstelSDK\Utils\VatCalculation;
use AstelSDK\Utils\URL;



class SharedView extends Singleton {

  private $translator;
  public $language = 'FR';
  public $version = 'front'; // 'front' or 'cake', to get the domain name used in translation keys

  public function __construct() {
    // $this->language = AstelContext::getInstance()->getLanguage();
  }

  /**
   * Render a view file from /src/AstelShared/View/
   * @param $path string Path to the view file, relative to /src/AstelShared/View/, without .php extension
   * @param $params array Parameters to be extracted as variables in the view file
   * @param $overrideVariableName string If set, the $params will be available in the view file under this variable name instead of being extracted as individual variables
   */
  public function render($path, $params = [], $overrideVariableName = null) {
    // For productCard, we want to have direct access to $result var 
    if ($overrideVariableName) {
      $$overrideVariableName = $params;
    }
    include __DIR__ . '/../AstelShared/View/' . $path . '.php';
  }

  public function setLanguage($language) {
    $this->language = $language;
    // We also need to set the language in the context to get the right translations
    // because issue with COMP : we loose language and get back to FR by default
    AstelContext::getInstance()->setLanguage($language);
  }

  public function getLanguage() {
    return $this->language;
  }

  public function setVersion($version) {
    $this->version = $version;
  }

  /**
   * TODO Deprecated replaced by translatePlayDescription - but still used for internet-bruxelles and table style display (vs card)
   * @param $playDescriptionPath in $product array
   * @param $product
   * @param string $version. 'front' or 'cake', to get the domain name used in translation keys
   * @param null $responsive
   *
   * @return null|string $description
   */
  static function getTranslatedPlayDescription($playDescriptionPath, $product, $version = 'front', $responsive = null) {

    $description = Hash::get($product, $playDescriptionPath, null);
    if (!$description) {
      return null;
    }
    if ($version == 'front') {
      $translation_domain = 'product';
    } else {
      $translation_domain = 'OrderAstelBe';
    }

    switch ($playDescriptionPath) {

      // MOBILE
      case 'play_description.mobile.included_minutes_calls':
        if ($description == 'UNLIMITED') {
          return self::getTranslation($translation_domain, 'tab_mobile_unlimited_call', $version);
        } else {
          return self::getTranslation($translation_domain, 'tab_mobile_minutes' . $responsive, $version, $description);
        };
        break;
      case 'play_description.mobile.included_data_volume':
        if ($description == 'UNLIMITED') {
          return self::getTranslation($translation_domain, 'tab_mobile_unlimited_internet', $version);
        } else {
          return self::getTranslation($translation_domain, 'tab_mobile_gb_data' . $responsive, $version, $description / 1000);
        }
        break;
      case 'play_description.mobile.included_sms':
        if ($description == 'UNLIMITED') {
          return self::getTranslation($translation_domain, 'tab_mobile_unlimited_sms', $version);
        } else {
          return self::getTranslation($translation_domain, 'tab_mobile_sms', $version, $description);
        }
        break;
      // INTERNET
      case 'play_description.internet.bandwidth_download':
        return self::getTranslation($translation_domain, 'tab_internet_mbps', $version, $description);
        break;
      case 'play_description.internet.bandwidth_upload':
        return self::getTranslation($translation_domain, 'tab_internet_mbps', $version, $description);
        break;
      case 'play_description.internet.bandwidth_volume':
        if ($description == 'UNLIMITED') {
          return self::getTranslation($translation_domain, 'tab_unlimited', $version);
        } else {
          return self::getTranslation($translation_domain, 'tab_mobile_gb_data', $version, $description);
        }
        // FIX
      case 'play_description.fix.included_minutes_calls':
        if ($description == 'UNLIMITED') {
          //					return d__('product', 'tab_mobile_unlimited_call');
          return self::getTranslation($translation_domain, 'tab_mobile_unlimited_call', $version);
        } else if ($description == 'EWE') {
          //					return d__('product', 'tab_fixe_EWE');
          return self::getTranslation($translation_domain, 'tab_fixe_EWE', $version);
        } else {
          if ($description == 0) {
            return '/';
          }
          //					return d__('product', 'tab_mobile_minutes' . $responsive, $description);
          return self::getTranslation($translation_domain, 'tab_mobile_minutes' . $responsive, $version, $description);
        }
        // TV : info has no translation keys with data injected
      case 'play_description.tv.number_tv_channel':
        return self::getTranslation($translation_domain, 'tab_tv_number_of_channel', $version, $description);
        break;
      case 'play_description.tv.max_tv_channel':
        return self::getTranslation($translation_domain, 'tab_max_tv_channel', $version, $description);
        break;
      case 'play_description.tv.decoder_application':
        return self::getTranslation($translation_domain, 'tab_tv_decoder_application', $version, $description);
        break;
      case 'play_description.tv.tab_tv_decoder_only':
        return self::getTranslation($translation_domain, 'tab_tv_decoder_only', $version, $description);
        break;
      case 'play_description.tv.application_only':
        return self::getTranslation($translation_domain, 'tab_tv_application_without_decoder', $version, $description);
        break;
      default:
        return $description;
    }
  }




  /**
   * @param $domain
   * domain may be array with 'front' and 'cake' keys
   * I.E
   */
  static function getTranslation($domain, $key, $version, $params = []) {
    switch ($version) {
      case 'front':
        if (is_array($domain)) {
          $domain = $domain['front'];
        }
        return d__($domain, $key, $params);
        break;
      case 'cake':
        if (is_array($domain)) {
          $domain = $domain['cake'];
        }
        return __d($domain, $key, $params);
    }
  }


  public static function renderStar($quality_score) {

    $html = '<div class="d-inline">';

    $quality = $quality_score / 20;
    $quality = ceil($quality * 2) / 2;

    $s = 0;
    $fullStars = floor($quality);
    while ($s < $fullStars) {
      $html .= ' <i class="fa fa-star"></i> ';
      $s++;
    }
    $halfStars = ceil($quality) - $fullStars;
    $s = 0;
    while ($s < $halfStars) {
      $html .= ' <i class="fa fa-star-half-o"></i> ';
      $s++;
    }
    $emptyStats = 5 - $fullStars - $halfStars;
    $s = 0;
    while ($s < $emptyStats) {
      $html .= ' <i class="fa fa-star-o"></i> ';
      $s++;
    }

    $html .= '</div>';

    return $html;
  }

  public function getGsmDetails($product) {
    $Product = Product::getInstance();
    if ($Product->isType($product, 'M')) {
      $details = [];
      $details['included_data_volume'] = $this->translatePlayDescription('play_description.mobile.included_data_volume', $product);
      $details['included_sms'] = $this->translatePlayDescription('play_description.mobile.included_sms', $product);
      $details['included_minutes_calls'] = $this->translatePlayDescription('play_description.mobile.included_minutes_calls', $product);
      // #4310 refreshed card: data + calls on the line, SMS moved to the details
      $description = Hash::get($product, 'play_description.mobile.price_description.' . $this->language);
      return [
        'details'     => '<span class="fs100 fw700 text-darkblue pr-1">' . Translate::get('gsm') . '</span>' . implode(', ', $details),
        'details_short' => '<span class="fw700 text-darkblue pr-1">' . Translate::get('gsm') . '</span>' . implode(' · ', array_filter([$details['included_data_volume'], $details['included_minutes_calls']])),
        'description_short' => self::joinDescription([$details['included_sms'], $description]),
        'details_clean' => Translate::get('gsm') . ': ' . strip_tags(implode(', ', $details)),
        'description' => $description,
        'label'       => self::getPlayIconLight('mobile', 26),
        'count'       => $product['count'],
      ];
    } else {
      return false;
    }
  }

  public function getInternetDetails($product, $version = null) {
    $Product = Product::getInstance();
    if ($Product->isType($product, 'I')) {
      $data = [];
      $data['bandwidth_download'] = self::translatePlayDescription('play_description.internet.bandwidth_download', $product);
      $data['bandwidth_volume'] = '<br>' . self::translatePlayDescription('play_description.internet.bandwidth_volume', $product);
      $data['bandwidth_upload'] = self::translatePlayDescription('play_description.internet.bandwidth_upload', $product);
      $extra_data = [];
      //  display upload speed in details for Astel
      $is_wifi_modem_provided = Hash::get($product, 'play_description.internet.is_wifi_modem_provided', 0);
      if ($is_wifi_modem_provided != 0) {
        $extra_data['is_wifi_modem_provided'] = "Modem Wi-Fi";
      }
      $extra_data_string = implode(', ', $extra_data);
      $original_description = Hash::get($product, 'play_description.internet.price_description.' . $this->language);
      $description_with_extra = $extra_data_string . '<br> ' . $original_description;
      // #4310 refreshed card: download + upload + volume on the line, modem moved to the details
      $short = [$data['bandwidth_download'], $data['bandwidth_upload'], self::translatePlayDescription('play_description.internet.bandwidth_volume', $product)];
      return [
        'details'     => '<span class="fs100 fw700 text-darkblue pr-1">' . Translate::get('internet') . '</span>' . implode(', ', $data),
        'details_short' => '<span class="fw700 text-darkblue pr-1">' . Translate::get('internet') . '</span>' . implode(' · ', array_filter($short)),
        'description_short' => self::joinDescription([$extra_data_string, $original_description]),
        'details_clean' => Translate::get('internet') . ': ' . strip_tags(implode(', ', $data)),
        'description' => $description_with_extra,
        'label'       => self::getPlayIconLight('internet', 26),
      ];
    } else {
      return false;
    }
  }

  public function getFixDetails($product) {
    $Product = Product::getInstance();
    if ($Product->isType($product, 'F')) {
      return [
        'details'     => '<span class="fs100 fw700 text-darkblue pr-1">' . Translate::get('fix') . '</span> ' . self::translatePlayDescription('play_description.fix.included_minutes_calls', $product),
        'details_short' => '<span class="fw700 text-darkblue pr-1">' . Translate::get('fix') . '</span> ' . self::translatePlayDescription('play_description.fix.included_minutes_calls', $product),
        'description_short' => Hash::get($product, 'play_description.fix.price_description.' . $this->language),
        'details_clean' => Translate::get('fix') . ': ' . strip_tags(implode(', ', (array)self::translatePlayDescription('play_description.fix.included_minutes_calls', $product))),
        'description' => Hash::get($product, 'play_description.fix.price_description.' . $this->language),
        'label'       => self::getPlayIconLight('fix', 26),
      ];
    } else {
      return false;
    }
  }

  public function getTVDetails($product) {
    $Product = Product::getInstance();
    if ($Product->isType($product, 'T')) {
      $data = [];
      $data['number_tv_channel'] = self::translatePlayDescription('play_description.tv.number_tv_channel', $product);
      if (Hash::get($product, 'play_description.tv.decoder_application')) {
        // Replace boolean decoder_only by the number of tv max for translation
        $product['play_description']['tv']['decoder_application'] = Hash::get($product, 'play_description.tv.size_number_tv_max');
        $data['decoder_application'] = self::translatePlayDescription('play_description.tv.decoder_application', $product);
      } elseif (Hash::get($product, 'play_description.tv.decoder_only')) {
        // Replace boolean decoder_only by the number of tv max for translation
        $product['play_description']['tv']['decoder_only'] = Hash::get($product, 'play_description.tv.size_number_tv_max');
        $data['decoder_only'] = self::translatePlayDescription('play_description.tv.decoder_only', $product);
      } else {
        $data['application_only'] = self::translatePlayDescription('play_description.tv.application_only', $product);
      }
      // #4310 refreshed card: channels + how to watch (decoder / decoder + app / app), max decoders moved to the details
      if (isset($data['decoder_application'])) {
        $tvAccess = Translate::get('short_tv_decoder_app');
      } elseif (isset($data['decoder_only'])) {
        $tvAccess = Translate::get('short_tv_decoder');
      } else {
        $tvAccess = Translate::get('short_tv_app');
      }
      $tvDecoderDetail = isset($data['decoder_application']) ? $data['decoder_application'] : (isset($data['decoder_only']) ? $data['decoder_only'] : $data['application_only']);
      $description = Hash::get($product, 'play_description.tv.price_description.' . $this->language);
      return [
        'details'     => '<span class="fs100 fw700 text-darkblue pr-1">' . Translate::get('tv') . '</span> ' . implode(', ', $data),
        'details_short' => '<span class="fw700 text-darkblue pr-1">' . Translate::get('tv') . '</span> ' . implode(' · ', array_filter([$data['number_tv_channel'], $tvAccess])),
        'description_short' => self::joinDescription([str_replace('<br>', ' ', $tvDecoderDetail), $description]),
        'details_clean' => Translate::get('tv') . ': ' . strip_tags(implode(', ', $data)),
        'description' => $description,
        'label'       => self::getPlayIconLight('tv', 26),
      ];
    } else {
      return false;
    }
  }

  /**
   * @param $playDescriptionPath in $product array
   * @param $product
   * @param string $version. 'front' or 'cake', to get the domain name used in translation keys
   * @param null $responsive
   *
   * @return null|string $description
   */
  public function translatePlayDescription($playDescriptionPath, $product) {
    $description = Hash::get($product, $playDescriptionPath, null);
    if (!$description) {
      return null;
    }
    if ($this->version == 'front') {
      $translation_domain = 'product';
    } else {
      $translation_domain = 'ProductAstelBe';
    }

    switch ($playDescriptionPath) {

      // MOBILE
      case 'play_description.mobile.included_minutes_calls':
        if ($description == 'UNLIMITED') {
          // return self::getTranslation($translation_domain, 'included_minutes_calls_unlimited', $this->version);
          return Translate::get('included_minutes_calls_unlimited');
        } else {
          // return self::getTranslation($translation_domain, 'included_minutes_calls', $this->version, $description);
          return Translate::get('included_minutes_calls', $description);
        };
        break;
      case 'play_description.mobile.included_data_volume':
        if ($description == 'UNLIMITED') {
          // return self::getTranslation($translation_domain, 'included_data_volume_unlimited', $this->version);
          return Translate::get('included_data_volume_unlimited');
        } else {
          // return self::getTranslation($translation_domain, 'included_data_volume', $this->version, $description / 1000);
          return Translate::get('included_data_volume', $description / 1000);
        }
      case 'play_description.mobile.included_sms':
        if ($description == 'UNLIMITED') {
          // return self::getTranslation($translation_domain, 'included_sms_unlimited', $this->version);
          return Translate::get('included_sms_unlimited');
        } else {
          // return self::getTranslation($translation_domain, 'included_sms', $this->version, $description);
          return Translate::get('included_sms', $description);
        }
        // INTERNET
      case 'play_description.internet.bandwidth_download':
        // return self::getTranslation($translation_domain, 'bandwidth_download', $this->version, $description);
        return Translate::get('bandwidth_download', $description);
      case 'play_description.internet.bandwidth_upload':
        // return self::getTranslation($translation_domain, 'bandwidth_upload', $this->version, $description);
        return Translate::get('bandwidth_upload', $description);
      case 'play_description.internet.bandwidth_volume':
        if ($description == 'UNLIMITED') {
          // return self::getTranslation($translation_domain, 'bandwidth_volume_unlimited', $this->version);
          return Translate::get('bandwidth_volume_unlimited');
        } else {
          // return self::getTranslation($translation_domain, 'bandwidth_volume', $this->version, $description);
          return Translate::get('bandwidth_volume', $description);
        }
        // FIX
      case 'play_description.fix.included_minutes_calls':
        if ($description == 'UNLIMITED') {
          // return self::getTranslation($translation_domain, 'included_minutes_calls_unlimited', $this->version);
          return Translate::get('included_minutes_calls_unlimited');
        } else if ($description == 'EWE') {
          // return self::getTranslation($translation_domain, 'included_minutes_calls_EWE', $this->version);
          return Translate::get('included_minutes_calls_EWE');
        } else {
          if ($description == 0) {
            return '/';
          }
          // return self::getTranslation($translation_domain, 'included_minutes_calls', $this->version, $description);
          return Translate::get('included_minutes_calls', $description);
        }
        // TV
      case 'play_description.tv.number_tv_channel':
        // return self::getTranslation($translation_domain, 'number_tv_channel', $this->version, $description);
        return Translate::get('number_tv_channel', $description);
      case 'play_description.tv.max_tv_channel':
        // return self::getTranslation($translation_domain, 'max_tv_channel', $this->version, $description);
        return Translate::get('max_tv_channel', $description);
      case 'play_description.tv.decoder_application':
        // return self::getTranslation($translation_domain, 'decoder_application', $this->version, $description);
        return Translate::get('decoder_application', $description);
      case 'play_description.tv.decoder_only':
        // return self::getTranslation($translation_domain, 'decoder_only', $this->version, $description);
        return Translate::get('decoder_only', $description);
      case 'play_description.tv.application_only':
        // return self::getTranslation($translation_domain, 'application_only', $this->version, $description);
        return Translate::get('application_only', $description);
      default:
        return $description;
    }
  }

  /**
   * #4310 Light line icons of the plays for the refreshed card: same 24px grid, same stroke, decorative (the play name is written next to it)
   * @param string $play internet|tv|fix|mobile
   * @param int $size width and height in px
   * @param string $extraClass css classes added to the svg
   * @param string $color stroke color
   * @return string svg
   */
  static function getPlayIconLight($play, $size = 22, $extraClass = '', $color = '#213B82') {
    $paths = [
      // laptop
      'internet' => '<rect x="4" y="5" width="16" height="11" rx="1.5"/><path d="M2 19h20"/>',
      // screen on a stand
      'tv'       => '<rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M12 16v4"/><path d="M8 20h8"/>',
      // handset, tilted like the previous icon (own drawing)
      'fix'      => '<path d="M5 3.5h3a1 1 0 0 1 1 .9l.5 3.6a1 1 0 0 1-.4 1L7.3 10.3a12 12 0 0 0 6.4 6.4l1.3-1.8a1 1 0 0 1 1-.4l3.6.5a1 1 0 0 1 .9 1v3a1.5 1.5 0 0 1-1.6 1.5C10.5 20 4 13.5 3.5 5.1A1.5 1.5 0 0 1 5 3.5z"/>',
      // smartphone
      'mobile'   => '<rect x="6.5" y="2.5" width="11" height="19" rx="2"/><path d="M11 18.5h2"/>',
    ];
    if (!isset($paths[$play])) {
      return '';
    }
    return '<svg class="play-icon-light' . ($extraClass ? ' ' . $extraClass : '') . '" xmlns="http://www.w3.org/2000/svg" width="' . (int)$size . '" height="' . (int)$size . '" viewBox="0 0 24 24" fill="none" stroke="' . htmlspecialchars($color) . '" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$play] . '</svg>';
  }

  /**
   * #4310 Details of a play in the refreshed card: extra infos moved out of the play line + the operator description
   */
  static function joinDescription($parts) {
    $parts = array_filter($parts, function ($part) {
      return trim(strip_tags((string)$part)) !== '';
    });
    return implode('<br>', $parts);
  }

  static function getDisplayedProductCount($item) {
    if ($item['plays']['mobile'] != false && $item['count'] > 1) {
      return $item['count'] . '&nbspx&nbsp';
    } else {
      return '';
    }
  }

  /**
   * Check if a result has only mobile to conditionnaly display summary stuffs
   * @param $result card result
   * @return bool
   * */
  static function isOnlyMobile($result) {
    $isOnlyMobile = true;
    foreach ($result['products'] as $product) {
      // If at least one play has a description, it's not a solo mobile result
      foreach (['internet', 'tv', 'fix'] as $play) {

        if (!empty($product['plays'][$play])) {
          $isOnlyMobile = false;
        }
      }
    }
    return $isOnlyMobile;
  }

  /**
   * Format a product to be displayed in a card
   * @param $product
   * @param $version. Used for la-fibre, to have different display
   * @return array
   * Used in operator page and Compare page
   */
  public function formatProductForCard($product, $version = null) {
    $language = AstelContext::getInstance()->getLanguage();
    $formatted_product = [];

    // Product main info
    $formatted_product['id'] = Hash::get($product, 'id');
    $formatted_product['count'] = Hash::get($product, 'count');
    $formatted_product['short_name'] = Hash::get($product, 'short_name.' . $language, '');
    $formatted_product['name'] = Hash::get($product, 'name.' . $language, '');
    $formatted_product['brand_name'] = Hash::get($product, 'brand_name');
    $formatted_product['brand_slug'] = Hash::get($product, 'brand_slug');
    $formatted_product['brand_logo'] = Hash::get($product, 'brand.fact_sheet.logo.small');
    $formatted_product['product_sheet_url'] = Hash::get($product, 'web.product_sheet_url.' . $language, '');
    $formatted_product['brand_bg_color'] = $this->getBrandColorBg(Hash::get($product, 'brand.fact_sheet.color_code'));
    // #4310 brand color (hex with #), used as the top border of the refreshed card
    $brandColorCode = Hash::get($product, 'brand.fact_sheet.color_code');
    $formatted_product['brand_color'] = !empty($brandColorCode) ? '#' . ltrim($brandColorCode, '#') : '';

    // Product play details
    $formatted_product['plays']['internet'] = $this->getInternetDetails($product, $version);
    $formatted_product['plays']['tv'] = $this->getTVDetails($product);
    $formatted_product['plays']['fix'] = $this->getFixDetails($product);
    $formatted_product['plays']['mobile'] = $this->getGsmDetails($product);

    // Pricing
    // Done in summary (getProductResultSummary)

    return $formatted_product;
  }


  /**
   * @param brandHexColor - hexadecimal color code of the brand (without "#")
   * 
   * @return bgColor - rgba color code of the brand with 0.1 opacity
   * 
   * (duplicated in AstelBusinessHelper.php)
   */
  static function getBrandColorBg($brandHexColor) {
    $brandHexColor = (string)$brandHexColor;
    $bgColorR = hexdec(substr($brandHexColor, 0, 2));
    $bgColorG = hexdec(substr($brandHexColor, 2, 2));
    $bgColorB = hexdec(substr($brandHexColor, 4, 2));

    $bgColor = "rgba(" . $bgColorR . ", " . $bgColorG . ", " . $bgColorB . ", 0.1)";

    return $bgColor;
  }

  /**
   * Get setup fee (activation + installation) to be displayed in the product card
   * @param product
   * @param getOnlyActivationOrInstallation must be 'activation' or 'installation'. Used to get only one of those prices
   * @param options 
   * - css_classes : css classes to be added to the price
   * - bypass_vat_process : if true, bypass the vat process
   * 
   * @return string html of prices to be displayed
   */
  static function getProductActivationAndOrInstallationPrice($product, $getOnlyActivationOrInstallation = '', $options = []) {
    // Get and calculate prices
    if (empty($product)) {
      return '';
    }

    $activation_fee = Hash::get($product, 'activation_fee', 0);
    $installation_fee = Hash::get($product, 'installation_fee', 0);
    $activation_fee_reduced = Hash::get($product, 'activation_fee_reduced', 0);
    $installation_fee_reduced = Hash::get($product, 'installation_fee_reduced', 0);

    // Calculate setup fee
    $setup_fee_reduced = $activation_fee_reduced + $installation_fee_reduced;
    if ($activation_fee || $installation_fee) {
      $setup_fee = $activation_fee + $installation_fee;
    } else {
      $setup_fee = 0;
    }

    $css_classes = $options['css_classes'] ?: 'font-weight-bold';

    $html = '';
    switch ($getOnlyActivationOrInstallation) {
      case 'activation':
        $html .= Translate::get('activation_price');
        $html .= self::getHtmlForPriceWithPossibleReduction($activation_fee, $activation_fee_reduced, $css_classes);
        break;
      case 'installation':
        $html .= Translate::get('installation_price');
        $html .= self::getHtmlForPriceWithPossibleReduction($installation_fee, $installation_fee_reduced, $css_classes);
        break;
      default:
        // Get both. From comparator, is_solo_mobile
        $is_solo_mobile = (!empty($product['is_mobile']) && empty($product['is_fix']) && empty($product['is_internet']) && empty($product['is_tv'])) || $product['is_solo_mobile'] == true;
        if ($is_solo_mobile) {
          $html .= Translate::get('starting_costs_mobile');
        } else {
          $html .= Translate::get('starting_costs');
        }
        $html .= self::getHtmlForPriceWithPossibleReduction($setup_fee, $setup_fee_reduced, $css_classes);
    }

    return $html;
  }

  /**
   * @param $full_price
   * @param $reduced_price
   * @return string
   * Return html of price to be displayed. Add del full price. Display 'free' if price is 0
   */
  static function getHtmlForPriceWithPossibleReduction($full_price, $reduced_price, $css_classes = '') {
    $html = '';
    if ($full_price > $reduced_price) {
      $html .= '<del class="pr-2 text-crossedgrey">' . self::formatPrice($full_price) . '</del>';
      if ($reduced_price > 0) {
        $html .= '<span class="' . $css_classes . '">' . self::formatPrice($reduced_price) . '</span>';
      } else {
        $html .= '<span class="text-astelpink ' . $css_classes . '">' . Translate::get('free') . '</span>';
      }
    } else {
      if ($full_price > 0) {
        $html .= '<span class="' . $css_classes . '">' . self::formatPrice($full_price) . '</span>';
      } else {
        $html .= '<span class="text-astelpink ' . $css_classes . '">' . Translate::get('free') . '</span>';
      }
    }
    return $html;
  }

  /**
   * Format a price to be displayed in a card.
   * It will add the euro symbol and format the decimal part
   * @param $price
   * @param string $show_free_text. Alternatively, display 'free' if price is 0
   * @return string
   */
  static function formatPrice($price, $show_free_text = '') {
    $language = AstelContext::getInstance()->getLanguage();
    $price = floatval($price);
    $intPart = intval($price);
    $floatingpart = $price - $intPart;
    if ($floatingpart == 0) {
      $price = $intPart;
    } else {
      $price = number_format(round($price, 2), 2, ',', '.');
    }
    // if price is 0, display $show_free_text
    if ($price == 0 && $show_free_text != '') {
      return $show_free_text;
    }
    // add class around decimal
    $price = $language == 'NL' ? '<span class="currency-symbol">€</span>' . $price : $price . '&nbsp<span class="currency-symbol">€</span>';
    $exploded_price = explode(',', $price);
    if (isset($exploded_price[1])) {
      if ($exploded_price[1] != '00') {
        $price = $exploded_price[0] . '<span class="decimal">' . ',' . $exploded_price[1] . '</span>';
      } else {
        $price = $exploded_price[0];
      }
    }

    return $price;
  }


  /**
   * Cashback label displayed in a card - Used for front and COMP
   * @param $cashbackAmount
   * @return string|null null if there is no cashback
   */
  static function getDisplayedCashback($cashbackAmount) {
    if ($cashbackAmount == 0) {
      return null;
    }
    return self::formatPrice("-" . $cashbackAmount) . ' ' . Translate::get('refunded_by_astel');
  }

  /**
   * #4310 Raw data of the "your advantages" block of the product card: operator promo + Astel cashback.
   * Prices must already be processed with VAT.
   * @param array $data price, discounted_price (0 = no promo), discounted_price_period (0 = no end date),
   *   activation_fee, installation_fee, activation_fee_reduced, installation_fee_reduced, is_solo_mobile, cashback
   * @return array
   */
  static function getAdvantages($data) {
    $price = (float)Hash::get($data, 'price', 0);
    $discountedPrice = (float)Hash::get($data, 'discounted_price', 0);
    $setupFull = (float)Hash::get($data, 'activation_fee', 0) + (float)Hash::get($data, 'installation_fee', 0);
    $setupReduced = (float)Hash::get($data, 'activation_fee_reduced', 0) + (float)Hash::get($data, 'installation_fee_reduced', 0);

    return [
      'monthly_discount' => ($discountedPrice > 0 && $discountedPrice < $price) ? round($price - $discountedPrice, 2) : 0,
      'discount_period'  => (int)Hash::get($data, 'discounted_price_period', 0),
      'setup_discount'   => $setupFull > $setupReduced ? round($setupFull - $setupReduced, 2) : 0,
      'setup_offered'    => $setupFull > 0 && $setupReduced == 0,
      // same rule as getHtmlForPriceWithPossibleReduction(): the reduced price only counts when lower than the full price
      'setup_free'       => ($setupFull > $setupReduced ? $setupReduced : $setupFull) == 0,
      'is_solo_mobile'   => (bool)Hash::get($data, 'is_solo_mobile', false),
      'cashback'         => abs((float)Hash::get($data, 'cashback', 0)),
    ];
  }

  /**
   * #4310 Plain price for a sentence (no decimal superscript): "40 €" / "€40", "12,50 €"
   */
  static function formatPlainPrice($price) {
    $language = AstelContext::getInstance()->getLanguage();
    $price = (float)$price;
    $number = (floor($price) == $price) ? (string)(int)$price : number_format($price, 2, ',', '.');
    return $language == 'NL' ? '€' . $number : $number . '&nbsp;€';
  }

  /**
   * #4310 HTML of the "your advantages" block: what the operator gives + what Astel refunds on top.
   * @param array $advantages from getAdvantages()
   * @param bool $showCashback false when the partner has no cashback
   * @return string
   */
  static function renderAdvantages($advantages, $showCashback = true, $productNames = []) {
    if (empty($advantages)) {
      return '';
    }
    $html = '';

    // Operator promo
    $promoParts = [];
    if ($advantages['monthly_discount'] > 0) {
      $promoParts[] = $advantages['discount_period'] > 0
        ? Translate::get('advantages_monthly_during', [self::formatPlainPrice($advantages['monthly_discount']), $advantages['discount_period']])
        : Translate::get('advantages_monthly', [self::formatPlainPrice($advantages['monthly_discount'])]);
    }
    if ($advantages['setup_offered']) {
      $promoParts[] = Translate::get($advantages['is_solo_mobile'] ? 'advantages_activation_offered' : 'advantages_setup_offered');
    } elseif ($advantages['setup_discount'] > 0) {
      $promoParts[] = Translate::get($advantages['is_solo_mobile'] ? 'advantages_activation_reduced' : 'advantages_setup_reduced', [self::formatPlainPrice($advantages['setup_discount'])]);
    }
    // Gifts only written in the product name ("... + cadeau à 99 €", same wording in NL), not as a figured promo
    // (shown first: the most concrete advantage)
    $promoParts = array_merge(self::getGiftsFromProductNames($productNames), $promoParts);
    if (!empty($promoParts)) {
      $html .= '<p class="card-advantages__promo">' . Translate::get('advantages_operator_promo') . ' ' . implode(', ', $promoParts) . '</p>';
    }

    // Astel cashback, on top of the operator promo
    if ($showCashback && $advantages['cashback'] > 0) {
      $html .= '<button type="button" class="card-advantages__cashback" data-toggle="modal" data-target="#pluginModalCashback">'
        . '<span>' . Translate::get('advantages_cashback', [self::formatPlainPrice($advantages['cashback'])]) . '</span>'
        . ' <i class="fa fa-info-circle" aria-hidden="true"></i></button>';
    }

    return empty($html) ? '' : '<div class="card-advantages fs-base">' . $html . '</div>';
  }

  /**
   * #4310 Gifts written in product names, e.g. "Proximus Flex+ : internet Mega Fiber + Mobile Flex+ Maxi + cadeau à 99 €"
   * or "... + cadeau voor €99" => ["cadeau à 99 €"]. Each gift is returned once, even if several products carry it.
   * @param array $productNames
   * @return array
   */
  static function getGiftsFromProductNames($productNames) {
    $gifts = [];
    foreach ((array)$productNames as $name) {
      $name = html_entity_decode(strip_tags((string)$name), ENT_QUOTES, 'UTF-8');
      if (preg_match_all('/\+\s*(cadeau\b[^+]*)/iu', $name, $matches)) {
        foreach ($matches[1] as $gift) {
          $gift = trim(preg_replace('/\s+/u', ' ', $gift), " \t\n\r\0\x0B-–:,");
          $gift = mb_strtolower(mb_substr($gift, 0, 1)) . mb_substr($gift, 1); // "Cadeau" => "cadeau", like the other promo parts
          if ($gift !== '' && !in_array(mb_strtolower($gift), array_map('mb_strtolower', $gifts))) {
            $gifts[] = $gift;
          }
        }
      }
    }
    return array_map('htmlspecialchars', $gifts);
  }

  /**
   * @param $product
   * Prepare the summary of a product to be displayed in a card - Used for front, not for COMP
   */
  static function getProductResultSummary($product, $blockKey = 1) {
    // Cashback
    $displayed_cashback = self::getDisplayedCashback(Hash::get($product, 'commission.cashback_amount', 0));

    // Get the product price with the VAT processed
    $product = self::updateProductWithVat($product);

    // product savings
    $savings = self::calculateSavings($product);

    $qualityScore = (int)Hash::get($product, 'quality_score', 0);

    $result_summary = [
      'displayed_price'        => self::getDisplayedPrice($product, ['bypass_vat_process' => true, 'color-css-class' => 'text-blue', 'br-before-during-month' => true]),
      'total_cashback'         => $displayed_cashback,
      'phone_plug'             => self::displayPlugList([$product], $blockKey),
      'setup'                  => self::getProductActivationAndOrInstallationPrice($product),
      'max_activation_time'    => Translate::get('max_activation_time', [$product['brand_name'], $product['max_activation_time']]),
      'products_total_savings' => $savings > 0 ? Translate::get('total_savings', self::formatPrice($savings)) : null,
      'advantages'             => self::getAdvantages([
        'price'                    => Hash::get($product, 'price', 0),
        'discounted_price'         => Hash::get($product, 'discounted_price', 0),
        'discounted_price_period'  => Hash::get($product, 'discounted_price_period', 0),
        'activation_fee'           => Hash::get($product, 'activation_fee', 0),
        'installation_fee'         => Hash::get($product, 'installation_fee', 0),
        'activation_fee_reduced'   => Hash::get($product, 'activation_fee_reduced', 0),
        'installation_fee_reduced' => Hash::get($product, 'installation_fee_reduced', 0),
        'is_solo_mobile'           => !empty($product['is_mobile']) && empty($product['is_fix']) && empty($product['is_internet']) && empty($product['is_tv']),
        'cashback'                 => Hash::get($product, 'commission.cashback_amount', 0),
      ]),
      'quality_score_raw'      => $qualityScore,
      'quality_score'          => $qualityScore > 0 ? self::renderStar($qualityScore) : '',
    ];

    return $result_summary;
  }

  /**
   * Update product prices with VAT if needed
   */
  static function updateProductWithVat($product) {

    // Handle vat
    $VatCalculation = VatCalculation::getInstance();
    $websiteScopeProfessional = AstelContext::getInstance()->getIsProfessional();
    $productIsEncodedHTVA = Hash::get($product, 'is_htva', 0);

    // Reassign prices with the VAT processed to avoid handling it in savings et setups calculation
    $product['price'] = $VatCalculation->calculatePriceForceHTVA(Hash::get($product, 'price', 0), $productIsEncodedHTVA, $websiteScopeProfessional);
    $product['discounted_price'] = $VatCalculation->calculatePriceForceHTVA(Hash::get($product, 'discounted_price', 0), $productIsEncodedHTVA, $websiteScopeProfessional);
    $product['activation_fee'] = $VatCalculation->calculatePriceForceHTVA(Hash::get($product, 'activation_fee', 0), $productIsEncodedHTVA, $websiteScopeProfessional);
    $product['installation_fee'] = $VatCalculation->calculatePriceForceHTVA(Hash::get($product, 'installation_fee', 0), $productIsEncodedHTVA, $websiteScopeProfessional);
    $product['activation_fee_reduced'] = $VatCalculation->calculatePriceForceHTVA(Hash::get($product, 'activation_fee_reduced', 0), $productIsEncodedHTVA, $websiteScopeProfessional);
    $product['installation_fee_reduced'] = $VatCalculation->calculatePriceForceHTVA(Hash::get($product, 'installation_fee_reduced', 0), $productIsEncodedHTVA, $websiteScopeProfessional);

    return $product;
  }


  /**
   * Get the displayed price of a product
   * handle the discount and the duration
   * @param entity. could be a product, or an array with fees
   * @param options
   * - linebreak_after_main_price : if true, add a linebreak after the main price
   * - linebreak_after_duration : if true, add a linebreak after the duration
   * - price_path : path to the price in the entity. default is 'price'
   * - removeTextColor : if true, remove the text color
   * - bypass_vat_process : if true, bypass the vat process
   * - price_type : 'MONTH' or 'UNIT'. default is 'MONTH'
   * - free_text : text to display if price is 0. default is 'free'
   * @return string html of the displayed price
   */
  static function getDisplayedPrice($entity, $options = []) {
    // options handling
    // 2 linebreak options, 
    // - after main price (if discount), 
    // - between duration and price after
    $linebreak_after_main_price = Hash::get($options, 'linebreak_after_main_price', true);
    $linebreak_after_duration = Hash::get($options, 'linebreak_after_duration', false);

    $pricePath = 'price';
    if (isset($options['price_path'])) {
      $pricePath = $options['price_path'];
    }

    $removeTextColor = false;
    if ($options['removeTextColor'] === true) {
      $removeTextColor = true;
    }

    $freeText = Translate::get('free');
    if (isset($options['free_text'])) {
      $freeText = $options['free_text'];
    }
    $priceType = 'MONTH';
    if (isset($options['price_type'])) {
      $priceType = $options['price_type'];
    }
    $priceTypeText = ' ' . Translate::get('per_month');
    if ($priceType === 'UNIT') {
      $priceTypeText = '';
    }

    // price calculation
    $VatCalculation = VatCalculation::getInstance();
    $websiteScopeProfessional = AstelContext::getInstance()->getIsProfessional();
    $productIsEncodedHTVA = Hash::get($entity, 'is_htva', 0);

    if ($websiteScopeProfessional || $options['is_pro'] == 1) {
      $display_EVAT = true; // Display HTVA if pro
    } else {
      $display_EVAT = false; // No TTC displayed when private
    }

    // Bypass vat process. In COMP, the vat is already removed, per product, if needed.
    if ($options['bypass_vat_process'] == true) {
      $websiteScopeProfessional = 0;
      $productIsEncodedHTVA = 0;
    }

    $discountedPrice = 0;
    if ($pricePath === 'price') {
      $discountedPrice = $VatCalculation->calculatePriceForceHTVA(Hash::get($entity, 'discounted_price', 0), $productIsEncodedHTVA, $websiteScopeProfessional);
    }
    $price = $VatCalculation->calculatePriceForceHTVA(Hash::get($entity, $pricePath, 0), $productIsEncodedHTVA, $websiteScopeProfessional);

    $isDiscount = false;
    $isDuration = false;
    if ($discountedPrice > 0 && $discountedPrice !== $price) {
      $isDiscount = true;
    }
    $discountedPricePeriod = Hash::get($entity, 'discounted_price_period', 0);
    if ($discountedPricePeriod > 0) {
      $isDiscount = true;
      $isDuration = true;
    }

    $displayedPriceText = '';
    if ($isDiscount) {
      // There is a discount : "20 € while 6 month, then 30€ /month"
      // Main price part : 
      // "20 € / month"
      if ($discountedPrice == 0) {
        // "Free"
        $displayedPriceText .= '<span class="' . ($removeTextColor ? '' : 'text-astelpink') . ' big-product-price"><b>' .  $freeText . ' </b></span>';
      } else {
        // "20 € / month"
        $displayedPriceText .= '<span class="' . ($removeTextColor ? '' : 'text-astelpink') . ' big-product-price"><b>' . self::formatPrice($discountedPrice) . ' </b></span>' . '<span class="' . ($removeTextColor ? '' : 'text-astelpink') . '  ' . (!$linebreak_after_main_price ? 'pr-2' : '') . '">' . $priceTypeText . '</span> ';
      }
      // linebreak
      if ($linebreak_after_main_price) {
        $displayedPriceText .= '<br>';
      }
      if ($isDuration) {
        // "while 6 month"
        $displayedPriceText .= '<span class=""> ' . Translate::get('during_months', $discountedPricePeriod) . ',</span> ';
        // linebreak
        if ($linebreak_after_duration) {
          $displayedPriceText .= '<br>';
        }
        // "then"
        $displayedPriceText .= ' <span>' . Translate::get('price_after') . '</span> ';
      } else {
        // Life discount - Greg don't want to display anything. 
        // $displayedPriceText .= '<span class="pr-1">' . Translate::get('for life') . ' </span>';
      }
      // "30€ /month"
      $crossPriceIfDuration = !$isDuration; // del price if discount is forever
      $displayedPriceText .= '<span class="regular-product-price font-weight-bold' . ($crossPriceIfDuration ? ' crossed' : '') . '">' . self::formatPrice($price) . '</span>' . ' ' . Translate::get('per_month');
      if ($display_EVAT) {
        $displayedPriceText .= '<span class="vat">' . Translate::get('EVAT') . '</span>';
      }
    } else {
      // No discount : "20 €/month"
      $displayedPriceText .= '<span class="' . ($removeTextColor ? '' : 'text-astelpink') . ' big-product-price"><b>' . self::formatPrice($price) . '</b></span>' . '<span class="' . ($removeTextColor ? '' : 'text-astelpink') . ' fs094 ml-1">' . $priceTypeText . '</span>';
      if ($display_EVAT) {
        $displayedPriceText .= '<span class="vat">' . Translate::get('EVAT') . '</span>';
      }
    }
    return $displayedPriceText;
  }

  /**
   * @param $product
   *
   * @return float
   *
   * Product savings is monthly discount + installation and activation fee discounts + cashback.
   *
   * For cashback, product must be passed with 'commission' embedded, as value comes from partner info
   */
  public static function calculateSavings($product) {

    // Config default price period if promo are unlimited - we calculate promo savings only for a restricted period
    $discounted_price_period_in_month = 12;
    $savings = 0;
    // Calculate savings on setup
    $total_setup_price = Hash::get($product, 'activation_fee', 0) + Hash::get($product, 'installation_fee', 0);
    $reduced_total_setup_price = Hash::get($product, 'activation_fee_reduced', 0) + Hash::get($product, 'installation_fee_reduced', 0);
    $savings += ($total_setup_price > $reduced_total_setup_price ? $total_setup_price - $reduced_total_setup_price : 0);

    // Add price promo savings
    // For a lifetime promo, we calculate only on discounted_price_period_in_month
    if ($product['discounted_price'] > 0 && $product['discounted_price_period'] == 0) {
      $product['discounted_price_period'] = $discounted_price_period_in_month;
    }
    $savings += ($product['price'] - $product['discounted_price']) * $product['discounted_price_period'];
    // Note: If no promo, product has discounted_price at 0 and duration at 0, as it multiply by 0 it still 0

    // Cashback (product need 'commission' embedded) Cashback always TVAC
    $savings += Hash::get($product, 'commission.cashback_amount', 0);
    return $savings;
  }

  /**
   * This function retrieves plug tags from a given array of products.
   * Each product can contain multiple tags, and the function organizes these tags by product ID.
   *
   * @param array $products An array containing product data, where each product can have multiple tags.
   * @return array An associative array where the keys are product IDs and the values are arrays of tags.
   */
  private static function getPlugTag($products = []) {
    // Initialize an empty array to store tags by product ID
    $tags = [];

    // Iterate through each products
    foreach ($products as $product) {
      // Initialize an empty array for the current product's tags

      // Iterate through each tag (if the product has any) and add it to the product's tag array
      if (isset($product['tag'])) {
        foreach ($product['tag'] as $tag) {
          $tags[$product['id']][] = $tag;
        }
      }
    }

    // Return the associative array of tags organized by product ID
    return $tags;
  }


  /**
   * This function generates HTML content for displaying a list of plugs in a modal dialog.
   * It takes a block of plugs and a modal key as parameters.
   *
   * @param array $products An array containing products.
   * @param string $modalKey A unique key for the modal dialog.
   * @return string|null The generated HTML content or null if the block is empty.
   */
  public static function displayPlugList($products, $modalKey) {
    $language = AstelContext::getInstance()->getLanguage();

    // Retrieve plug tags from the block
    $blockPlugs = self::getPlugTag($products);

    // Initialize variables for modal link and modal content
    $plugsModaleLink = "";

    $plugsModale = "";

    // Check if there are any plugs in the block
    if (!empty($blockPlugs)) {
      $productsInBlockIndex = 1;

      // Iterate through each block's product
      foreach ($blockPlugs as $plugsByProduct) {
        $plugsInProductIndex = 1;

        // Add 'AND' separator if there are multiple products inside the block
        if ($productsInBlockIndex > 1 && !empty($plugsByProduct)) {
          $plugsModaleLink .= Translate::get('and') . '<br>';

          $plugsModale .=
            '<div class="m-5">
							<hr class="m-0">
							<div class="centered-axis-x">
								<span class="font-s-11 bg-white px-3 text-uppercase">' .
            strtoupper(Translate::get('and')) .
            '</span>
							</div>
						</div>';
        }

        // Iterate through each plug in the product
        foreach ($plugsByProduct as $plug) {
          // Check if the plug belongs to the specific tag group
          if ($plug['tag_group_id'] == 15) {
            // Add 'OR' separator if there are multiple plugs in the product
            if ($plugsInProductIndex > 1) {
              $plugsModaleLink .= Translate::get('or') . '<br>';

              $plugsModale .=
                '<div class="m-5">
									<hr class="m-0">
									<div class="centered-axis-x">
										<span class="font-s-11 bg-white px-3 text-uppercase">' .
                strtoupper(Translate::get('or')) .
                '</span>
									</div>
								</div>';
            }

            // Add plug details to the modal link and modal content
            $plugsModaleLink .= Hash::get($plug, 'value_translated.' . $language) . '<br>';

            $plugsModale .= '<p class="font-weight-bold h5 text-black">' . Hash::get($plug, 'value_translated.' . $language) . '</p>';
            $plugsModale .= '<p>' . Hash::get($plug, 'description_translated.' . $language) . '</p>';
            if (Hash::get($plug, 'banner_picture.' . $language, false)) {
              $plugsModale .= '<div class="text-center"><img src="' . URL::cdnImageResize(Hash::get($plug, 'banner_picture.' . $language), 820) . '" class="img-fluid" loading="lazy"></div>';
            }
          }

          $plugsInProductIndex++;
        }

        $productsInBlockIndex++;
      }

      // Format the modal link and modal content
      $formattedModaleLink =
        '<p class="fs087 mt-1 mb-2 cursor-pointer noUnderline" data-toggle="modal" data-target="#modalPlugs_' . $modalKey . '">
						<span class=underlinedTitle>' . Translate::get('plug_used') . '<i class=" pl-2 fa fa-info"></i></span><br>'
        . $plugsModaleLink .
        '</p>';

      $formattedModale =
        '<div class="modal fade" id="modalPlugs_' . $modalKey . '" tabindex="-1" role="dialog" aria-labelledby="modal' . Translate::get('plug_used') . '" aria-hidden="true">
					<div class="modal-dialog modal-dialog-centered modal-md" role="document">
						<div class="modal-content">
							<div class="modal-header">
								<div class="h5 text-black modal-title">
									' . Translate::get('plug_used') . '
								</div>
								<button type="button" class="close" data-dismiss="modal" aria-label="Close">
									<span aria-hidden="true">&times;</span>
								</button>
							</div>
							<div class="modal-body">
								<div id="plug_112" class="mb-4">' . $plugsModale . '</div>
							</div>
						</div>
					</div>
				</div>';

      // Return the combined modal link and modal content
      $return = $formattedModaleLink . $formattedModale;

      return $return;
    } else {
      // Return null if there are no plugs in the block
      return null;
    }
  }


  /**
   * Get the label to be displayed on top of La fibre cards
   * @param product. Must contain embeded tags
   * @param plugIds. String List of phone plug tags from website config
   * return
   */
  public function getPlugTypeLabel($product, $plugIds) {
    $plugTypeLabel = null;
    $plugIds = explode(',', $plugIds);
    $tags = Hash::get($product, 'tag', null);
    if (is_array($tags)) {
      $plugs = [];
      foreach ($tags as $tag) {
        // Check if tag is a used phone plug
        if ($tag['tag_group_id'] == 15 && in_array($tag['id'], $plugIds)) {
          if ($tag['id'] == 117) { // proximus
            $plugTypeLabel =  [
              'content' => Translate::get('fiber_to_the_home'),
              'color' => 'bg-success',
              'modal_id' => 'modalFTTH',
            ];
            break;
          }
          if ($tag['id'] == 113 || $tag['id'] == 137) { // voo & telenet
            $plugTypeLabel =  [
              'content' => Translate::get('hybrid_fiber_coax'),
              'color' => 'bg-grey',
              'modal_id' => 'modalHFC',
            ];
            break;
          }
        }
      }
    }

    return $plugTypeLabel;
  }

  /**
   * Render a "Call Me" button that opens the shared modal with form
   * @param $productCardId string The ID of the product card
   * @param $operatorName string The name of the operator
   * @param $callCenterOpen array|null Call center configuration
   * @param $productName string The name of the product
   * @param $productUrl string The URL of the product
   * @return string HTML for the call me button
   */
  public function renderCallMeLink($productCardId, $operatorName = '', $callCenterOpen = null, $productName = '', $productUrl = '', $productsJson = '', $orderUrl = '', $asLink = false) {
    $language = AstelContext::getInstance()->getLanguage();
    $timeslotsActive = is_array($callCenterOpen) ? ($callCenterOpen['timeslots_active'][$language] ?? true) : true;

    if (!$timeslotsActive || $callCenterOpen['is_available_time_slot'][$language] == 0) {
      return '';
    }

    $partnerName = is_array($callCenterOpen) ? ($callCenterOpen['partner_name'] ?? $operatorName) : $operatorName;

    $dataAttrs  = 'data-card-id="' . htmlspecialchars($productCardId) . '" ';
    $dataAttrs .= 'data-operator-name="' . htmlspecialchars(is_scalar($operatorName) ? (string)$operatorName : '') . '" ';
    $dataAttrs .= 'data-partner-name="' . htmlspecialchars(is_scalar($partnerName) ? (string)$partnerName : '') . '" ';
    $dataAttrs .= 'data-language="' . htmlspecialchars($language) . '" ';
    $dataAttrs .= 'data-product-name="' . htmlspecialchars($productName) . '" ';
    $dataAttrs .= 'data-product-url="' . htmlspecialchars($productUrl) . '" ';
    if (!empty($productsJson)) {
      $dataAttrs .= 'data-products-json="' . htmlspecialchars($productsJson) . '" ';
    }
    if (!empty($orderUrl)) {
      $dataAttrs .= 'data-order-url="' . htmlspecialchars($orderUrl) . '" ';
    }

    $label = '<i class="fa fa-phone mr-2"></i>' . Translate::get('call_me_request');
    $toggle = 'data-toggle="modal" data-target="#modalCallMeShared" ';

    if ($asLink) {
      $html  = '<a href="#" class="callMeButton small" ' . $toggle . $dataAttrs;
      $html .= 'title="' . htmlspecialchars(Translate::get('call_me_request')) . '">';
      $html .= $label . '</a>';
    } else {
      $html  = '<button type="button" class="btn btn-sm callMeButton" ' . $toggle . $dataAttrs;
      $html .= 'title="' . htmlspecialchars(Translate::get('call_me_request')) . '">';
      $html .= $label . '</button>';
    }

    return $html;
  }

  /**
   * Render the shared "Call Me" modal with form
   * @param $callCenterOpen array|null Call center configuration
   * @return string HTML for the complete modal with form
   */
  public function renderCallMeModal($callCenterOpen = null, $recaptchaSiteKey = '') {
    // Shared modal: operator and product are filled in by JS when a button opens it
    $operatorName = '';
    $productName = '';
    $productUrl = '';
    $language = AstelContext::getInstance()->getLanguage();
    $timeslotsActive = is_array($callCenterOpen) ? ($callCenterOpen['timeslots_active'][$language] ?? true) : true;
    if (!$timeslotsActive) {
      return '';
    }

    $modalId = 'modalCallMeShared';
    $elementIdPrefix = 'callme_shared';
    $partnerName = is_array($callCenterOpen) ? ($callCenterOpen['partner_name'] ?? $operatorName) : $operatorName;
    $operatorText = (!empty($partnerName) && is_scalar($partnerName)) ? ' ' . htmlspecialchars((string)$partnerName) : '';

    $openingHours  = is_array($callCenterOpen) ? ($callCenterOpen['call_center_opening_hours'][$language] ?? null) : null;
    $textToDisplay = is_array($callCenterOpen) ? ($callCenterOpen['text_to_display'][$language] ?? null) : null;

    $html = '<style>@media (max-width: 359px) { #' . htmlspecialchars($modalId) . ' .gender-options { flex-direction: column; } #' . htmlspecialchars($modalId) . ' .gender-options .form-check { margin-right: 0 !important; } }</style>';
    $html .= '<div class="modal fade" id="' . htmlspecialchars($modalId) . '" tabindex="-1" role="dialog" aria-labelledby="' . htmlspecialchars($modalId) . '_label" aria-hidden="true" data-language="' . htmlspecialchars($language) . '" data-operator-name="' . htmlspecialchars(is_scalar($operatorName) ? (string)$operatorName : '') . '" data-partner-name="' . htmlspecialchars(is_scalar($partnerName) ? (string)$partnerName : '') . '" data-recaptcha-site-key="' . htmlspecialchars($recaptchaSiteKey) . '">';
    $html .= '  <div class="modal-dialog modal-dialog-centered modal-md" role="document">';
    $html .= '    <div class="modal-content">';
    $html .= '      <div class="modal-header">';
    $html .= '        <div class="modal-title h5" id="' . htmlspecialchars($modalId) . '_label">' . Translate::get('call_me_request_title') . $operatorText . '</div>';
    $html .= '        <button type="button" class="close" data-dismiss="modal" aria-label="' . Translate::get('close') . '">';
    $html .= '          <span aria-hidden="true">&times;</span>';
    $html .= '        </button>';
    $html .= '      </div>';
    $html .= '      <div class="modal-body">';

    // Intro text
    $html .= '        <div class="form-group">';
    $html .= '          <p class="mb-0">' . Translate::get('call_me_intro_text') . '</p>';
    $html .= '        </div>';

    // Time opening schedules
    // Preferred callback time slot
    $availableSlots = is_array($callCenterOpen) ? ($callCenterOpen['available_slots'][$language] ?? []) : [];
    if (!empty($availableSlots)) {
      $html .= '<div class="call-center-hours mb-3 p-2 border rounded">';
      $html .= '<div class="form-group">';
      $html .= '<div>' . Translate::get('call_me_preferred_slot') . ' <span class="text-danger">*</span></div>';
      $html .= '<div class="call-me-slots mt-1">';

      if (!empty($textToDisplay)) {
        if (!empty($openingHours)) {
          $html .= '<p class="mb-0">' . nl2br(htmlspecialchars(str_replace('</br>', "\n", $openingHours))) . '</p>';
        }
      }

      foreach ($availableSlots as $i => $slot) {
        $inputId = 'callme_slot_' . $i;
        if ($slot['is_today']) {
          $dayLabel = Translate::get('call_me_today');
        } elseif ($slot['is_tomorrow']) {
          $dayLabel = Translate::get('call_me_tomorrow');
        } elseif (!empty($slot['is_next_week']) && $slot['is_next_week']) {
          $dayLabel = Translate::get('next_week') . ' ' . htmlspecialchars($slot['day_label']);
        } else {
          $dayLabel = htmlspecialchars($slot['day_label']);
        }
        $slotLabel = $dayLabel . ' · ' . htmlspecialchars($slot['from']) . ' - ' . htmlspecialchars($slot['to']);
        $rawSlotLabel = (!empty($slot['slot_date']) ? ' ' . htmlspecialchars($slot['slot_date']) : '') . ' · ' . htmlspecialchars($slot['from']) . ' - ' . htmlspecialchars($slot['to']);
        $html .= '<div class="form-check">';
        $html .= '<input class="form-check-input" type="radio" name="' . $elementIdPrefix . '_slot" id="' . $inputId . '" value="' . (int)$slot['slot_id'] . '" data-slot-raw-label="' . $rawSlotLabel . '"' . ($i === 0 ? ' checked' : '') . '>';
        $html .= '<label class="form-check-label" for="' . $inputId . '">' . $slotLabel . '</label>';
        $html .= '</div>';
      }
      $html .= '</div>';
      $html .= '<div class="text-danger small mt-1" id="' . $elementIdPrefix . '_slot_feedback" style="display:none">' . Translate::get('call_me_field_required') . '</div>';
      $html .= '</div>';
      $html .= '</div>';
    }

    // Gender
    $html .= '        <div class="form-group">';
    $html .= '          <label>' . Translate::get('call_me_gender') . ' <span class="text-danger">*</span></label>';
    $html .= '          <div class="d-flex gender-options gap-3">';
    $html .= '            <div class="form-check">';
    $html .= '              <input class="form-check-input" type="radio" name="' . $elementIdPrefix . '_gender" id="' . $elementIdPrefix . '_gender_M" value="M">';
    $html .= '              <label class="form-check-label" for="' . $elementIdPrefix . '_gender_M">' . Translate::get('call_me_gender_male') . '</label>';
    $html .= '            </div>';
    $html .= '            <div class="form-check">';
    $html .= '              <input class="form-check-input" type="radio" name="' . $elementIdPrefix . '_gender" id="' . $elementIdPrefix . '_gender_F" value="F">';
    $html .= '              <label class="form-check-label" for="' . $elementIdPrefix . '_gender_F">' . Translate::get('call_me_gender_female') . '</label>';
    $html .= '            </div>';
    $html .= '            <div class="form-check">';
    $html .= '              <input class="form-check-input" type="radio" name="' . $elementIdPrefix . '_gender" id="' . $elementIdPrefix . '_gender_O" value="O">';
    $html .= '              <label class="form-check-label" for="' . $elementIdPrefix . '_gender_O">' . Translate::get('call_me_gender_other') . '</label>';
    $html .= '            </div>';
    $html .= '          </div>';
    $html .= '          <div class="text-danger small mt-1" id="' . $elementIdPrefix . '_gender_feedback" style="display:none">' . Translate::get('call_me_field_required') . '</div>';
    $html .= '        </div>';

    // First name and Last name
    $html .= '        <div class="form-row">';
    $html .= '          <div class="form-group col-md-6">';
    $html .= '            <label for="' . $elementIdPrefix . '_firstname">' . Translate::get('call_me_firstname') . ' <span class="text-danger">*</span></label>';
    $html .= '            <input type="text" class="form-control" id="' . $elementIdPrefix . '_firstname" placeholder="' . Translate::get('call_me_firstname') . '" required>';
    $html .= '            <div class="invalid-feedback">' . Translate::get('call_me_field_required') . '</div>';
    $html .= '          </div>';
    $html .= '          <div class="form-group col-md-6">';
    $html .= '            <label for="' . $elementIdPrefix . '_lastname">' . Translate::get('call_me_lastname') . ' <span class="text-danger">*</span></label>';
    $html .= '            <input type="text" class="form-control" id="' . $elementIdPrefix . '_lastname" placeholder="' . Translate::get('call_me_lastname') . '" required>';
    $html .= '            <div class="invalid-feedback">' . Translate::get('call_me_field_required') . '</div>';
    $html .= '          </div>';
    $html .= '        </div>';

    // Address of installation - Google Place Autocomplete
    $html .= '        <div class="form-group">';
    $html .= '          <label>' . Translate::get('call_me_address_installation') . ' <span class="text-danger">*</span></label>';
    $html .= '          <div class="form-row">';
    $html .= '            <div class="form-group col-8">';
    $html .= '              <input type="text" class="form-control" id="' . $elementIdPrefix . '_street" placeholder="' . Translate::get('call_me_street') . '" data-validate="latinCharNum" required>';
    $html .= '              <div class="invalid-feedback">' . Translate::get('call_me_field_required') . '</div>';
    $html .= '            </div>';
    $html .= '            <div class="form-group col-4">';
    $html .= '              <input type="text" class="form-control" id="' . $elementIdPrefix . '_street_number" placeholder="' . Translate::get('call_me_street_number') . '" data-validate="latinCharNum" required>';
    $html .= '              <div class="invalid-feedback">' . Translate::get('call_me_field_required') . '</div>';
    $html .= '            </div>';
    $html .= '          </div>';
    $html .= '          <div class="form-row">';
    $html .= '            <div class="form-group col-4">';
    $html .= '              <input type="text" class="form-control" id="' . $elementIdPrefix . '_postal_code" placeholder="' . Translate::get('call_me_postal_code') . '" data-validate="latinCharNum" required>';
    $html .= '              <div class="invalid-feedback">' . Translate::get('call_me_field_required') . '</div>';
    $html .= '            </div>';
    $html .= '            <div class="form-group col-8">';
    $html .= '              <input type="text" class="form-control" id="' . $elementIdPrefix . '_city" placeholder="' . Translate::get('call_me_city') . '" data-validate="latinCharNum" required>';
    $html .= '              <div class="invalid-feedback">' . Translate::get('call_me_field_required') . '</div>';
    $html .= '            </div>';
    $html .= '          </div>';
    $html .= '        </div>';
    // Script to init Google Place Autocomplete when modal is shown
    $html .= '<script>';
    $html .= '(function() {';
    $html .= '  var modalEl = document.getElementById("' . $modalId . '");';
    $html .= '  if (modalEl) {';
    $html .= '    $(modalEl).on("shown.bs.modal", function() {';
    $html .= '      if (typeof initGooglePlaceAutocomplete === "function") {';
    $html .= '        initGooglePlaceAutocomplete("' . $elementIdPrefix . '");';
    $html .= '        setTimeout(function() {';
    $html .= '          var input = document.getElementById("' . $elementIdPrefix . '_autocomplete_input");';
    $html .= '          var hidden = document.getElementById("' . $elementIdPrefix . '_address");';
    $html .= '          if (input && hidden) {';
    $html .= '            var statusEl = document.getElementById("' . $elementIdPrefix . '_street1_status");';
    $html .= '            if (statusEl) {';
    $html .= '              new MutationObserver(function() {';
    $html .= '                hidden.value = input.value;';
    $html .= '              }).observe(statusEl, {childList: true, subtree: true});';
    $html .= '            }';
    $html .= '            input.addEventListener("change", function() { hidden.value = this.value; });';
    $html .= '          }';
    $html .= '        }, 100);';
    $html .= '      }';
    $html .= '    });';
    $html .= '  }';
    $html .= '})();';
    $html .= '</script>';

    // Phone number
    $html .= '        <div class="form-group">';
    $html .= '          <label for="' . $elementIdPrefix . '_phone">' . Translate::get('call_me_phone_number') . ' <span class="text-danger">*</span></label>';
    $html .= '          <input type="tel" class="form-control" id="' . $elementIdPrefix . '_phone" placeholder="' . Translate::get('call_me_phone_number_placeholder') . '" required>';
    $html .= '          <div class="invalid-feedback">' . Translate::get('call_me_phone_number_invalid') . '</div>';
    $html .= '        </div>';

    $html .= '      </div>';
    $html .= '      <div class="modal-footer flex-column align-items-stretch">';
    $html .= '        <div id="' . $elementIdPrefix . '_feedback" class="callme-feedback w-100 mb-2"></div>';
    $html .= '        <div class="d-flex justify-content-center w-100">';
    $html .= '          <button type="button" class="astel-btn"'
      . ' onclick="callMeHandleSubmit(this)"'
      . ' data-language="' . htmlspecialchars($language) . '"'
      . ' data-operator-name="' . htmlspecialchars(is_scalar($operatorName) ? (string)$operatorName : '') . '"'
      . ' data-partner-name="' . htmlspecialchars(is_scalar($partnerName) ? (string)$partnerName : '') . '"'
      . ' data-success-msg="' . htmlspecialchars(Translate::get('call_me_success')) . '"'
      . ' data-error-msg="' . htmlspecialchars(Translate::get('call_me_error')) . '"'
      . ' data-blacklisted-msg="' . htmlspecialchars(Translate::get('call_me_blacklisted')) . '"'
      . ' data-phone-error-msg="' . htmlspecialchars(Translate::get('call_me_phone_number_invalid')) . '"'
      . ' data-address-error-msg="' . htmlspecialchars(Translate::get('call_me_address_invalid')) . '"'
      . ' data-product-name="' . htmlspecialchars($productName) . '"'
      . ' data-product-url="' . htmlspecialchars($productUrl) . '"'
      . ' data-is-shared-modal="true"'
      . '>' . Translate::get('call_me_request') . '</button>';
    $html .= '        </div>';
    $html .= '      </div>';
    $html .= '    </div>';
    $html .= '  </div>';
    $html .= '</div>';

    return $html;
  }
}
