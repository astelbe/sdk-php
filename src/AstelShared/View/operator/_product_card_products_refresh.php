<?php

use AstelShared\Translate\Translate;

/**
 * #4310 Products of a refreshed product card (included by _product_card.php when the option card_refresh is on)
 * - main products: logo, title (never truncated, min height of 3 lines to align the cards), plays on short lines
 * - additional mobiles: one compact line each ("+ 2 x Proximus Mobile Smart", GSM 70 GB · Appels illimités),
 *   logo of their operator once on top of the list when it differs from the main product
 * - a single "see details" toggle for the whole card
 * Variables from _product_card.php: $result, $params
 */

$displayOperator = !isset($params['options']['display_operator_in_product_name']) || $params['options']['display_operator_in_product_name'] !== false;
$firstBrandName = null;
$addonBrandShown = null;
$cpt = 1;
foreach ($result['products'] as $item) {
  if ($firstBrandName === null) {
    $firstBrandName = $item['brand_name'];
  }
  $isMobileOnly = $item['plays']['mobile'] !== false && $item['plays']['internet'] === false && $item['plays']['tv'] === false && $item['plays']['fix'] === false;
  $productTitles = isset($result['result_summary']['product_titles'][$item['brand_name']]) ? $result['result_summary']['product_titles'][$item['brand_name']] : $item['brand_name'];
  // No "BASE BASE 29": the brand is not repeated when the product name already starts with it
  $shortName = trim($item['short_name']);
  $displayedName = stripos($shortName, $item['brand_name']) === 0 ? $shortName : $item['brand_name'] . ' ' . $shortName;
  $linkOpen = '';
  $linkClose = '';
  if ($item['product_sheet_url'] != '') {
    $linkOpen = '<a class="gtm-product-detail-link" href="' . $item['product_sheet_url'] . '" title="' . $item['brand_name'] . ' ' . $item['name'] . '"'
      . (!empty($params['product_link_in_new_tab']) ? ' target="_blank"' : '')
      . ' data-name="' . $item['name'] . '" data-brand="' . $item['brand_name'] . '">';
    $linkClose = '</a>';
  }

  if ($cpt > 1 && $isMobileOnly) {
    // ADDITIONAL MOBILE: compact line
?>
    <?php
    // other operator than the main product: its logo once, on top of its list of mobiles (all at the same operator)
    if ($displayOperator && $item['brand_name'] !== $firstBrandName && $item['brand_name'] !== $addonBrandShown) {
      $addonBrandShown = $item['brand_name']; ?>
      <div class="card-addon__brand">
        <img class="card-addon__logo" src="<?= \AstelSDK\Utils\URL::cdnImageResize($item['brand_logo'], 340) ?>" alt="<?= $item['brand_name'] ?>" title="<?= $productTitles ?>">
      </div>
    <?php } ?>
    <div class="card-addon">
      <span class="card-addon__plus fs-md" aria-hidden="true">+</span>
      <div class="card-addon__body">
        <?= $linkOpen ?>
        <h3 class="card-addon__name underlineWhenHovered fs-base"><?= self::getDisplayedProductCount($item) ?><?= $displayedName ?></h3>
        <?= $linkClose ?>
      </div>
      <?php // details on the full width of the card, aligned on the left edge (not under the "+") ?>
      <div class="card-addon__details">
        <div class="card-addon__plays product-plays fs-sm" style="border-left-color: <?= str_replace(', 0.1)', ', 0.35)', $item['brand_bg_color']) ?>"><?= self::getPlayIconLight('mobile', 18, 'card-addon__icon') ?><span><?= $item['plays']['mobile']['details_short'] ?></span></div>
        <div class="position-relative toggleProductListingDetails__content sub-details-infos">
          <?= $item['plays']['mobile']['description_short'] ?>
        </div>
      </div>
    </div>
  <?php
  } else {
    // MAIN PRODUCT: block
    if ($cpt > 1) { ?>
      <div class="card-addon__plus card-addon__plus--block fs-md" aria-hidden="true">+</div>
    <?php }
    if (($cpt == 1 || $item['brand_name'] !== $firstBrandName) && $displayOperator) { ?>
      <div class="my-2 text-center" style="height: 30px">
        <img src="<?= \AstelSDK\Utils\URL::cdnImageResize($item['brand_logo'], 340) ?>" alt="<?= $item['brand_name'] ?>" style="max-height:24px;" title="<?= $productTitles ?>">
      </div>
    <?php } ?>
    <?= $linkOpen ?>
    <h3 class="px-1 underlineWhenHovered card-title fs-md<?= $cpt == 1 ? ' card-title--main' : '' ?>">
      <?= self::getDisplayedProductCount($item) ?><?= $displayedName ?>
    </h3>
    <?= $linkClose ?>
    <div class="rounded-15 py-2 px-2 mb-2 card-plays" style="border-left-color: <?= str_replace(', 0.1)', ', 0.35)', $item['brand_bg_color']) ?>">
      <?php foreach ($item['plays'] as $playKey => $play) {
        if ($play === false) {
          continue;
        } ?>
        <div class="d-flex align-items-center card-plays__line fs-sm">
          <div class="mr-1 card-plays__icon">
            <?= self::getPlayIconLight($playKey) ?>
          </div>
          <div class="product-plays">
            <?= $play['details_short'] ?>
          </div>
        </div>
        <?php if (trim(strip_tags($play['description_short'])) !== '') { ?>
          <div class="position-relative toggleProductListingDetails__content sub-details-infos card-plays__details fs-sm">
            <?= $play['description_short'] ?>
          </div>
        <?php } ?>
      <?php } ?>
    </div>
<?php
  }
  $cpt++;
}
?>
<a href="#" onclick="toggleProductListingCards('<?= isset($params['id']) ? $params['id'] : '' ?>', this); return false;"
  role="button"
  aria-expanded="false"
  aria-controls="toggleProductListingDetails__content"
  class="d-block w-100 p-0 mb-2 text-center text-blue fs-sm toggleProductListingDetails">
  <span class="showDetails">
    <?= Translate::get('switch_details'); ?> <i class="astel-icon astel-icon-chevron-down"></i>
  </span>
  <span class="hideDetails d-none">
    <?= Translate::get('hide_details'); ?> <i class="astel-icon astel-icon-chevron-up"></i>
  </span>
</a>
