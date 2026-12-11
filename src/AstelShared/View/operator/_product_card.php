<?php

use AstelShared\Translate\Translate;
use CakeUtility\Hash;

// debug($result);
// #4310 refreshed card (Astel private websites): operator color as top border, neutral colors, "your advantages" block
$cardRefresh = !empty($params['options']['card_refresh']);
$cardBrandColor = '';
if ($cardRefresh) {
  $firstCardProduct = reset($result['products']);
  $cardBrandColor = !empty($firstCardProduct['brand_color']) ? $firstCardProduct['brand_color'] : '';
}
?>

<div class="product-card position-relative mb-3<?= !empty($isCurrent) ? ' current-highlight' : '' ?><?= $cardRefresh ? ' product-card--refresh' : '' ?>">

  <?php if (isset($result['result_index'])) {
  ?>
    <div class="result-index ml-2">
      <?= $result['result_index'] ?>
    </div>
  <?php } else {
    $result_index = $key + 1; ?>
    <div class="result-index ml-2">
      <?= $result_index  ?>
    </div>
  <?php } ?>
  <?php if (!empty($cashback) && !$cardRefresh) { ?>
    <div
      class="mt-n3 ml-3 py-0 px-3 cursor-pointer position-absolute rounded-sm plugin-hidden-optional-element cashback-amount bg-pink hoverUnderline modalClick "
      data-toggle="modal" data-target="#pluginModalCashback"
      style="color:#fff; top:2px; height:32px; line-height: 32px; right: 0.75rem; font-size: 0.9rem;">
      <?= $cashback ?> <i class="astel-icon astel-icon-info pl-1" style="font-size:1rem"></i>
    </div>
  <?php } ?>
  <div class="px-3 pt-4 pb-2 rounded-15 d-flex h-100 flex-column justify-content-between align-item-end information-box"<?= $cardBrandColor ? ' style="border-top-color: ' . htmlspecialchars($cardBrandColor) . '"' : '' ?>>
    <?php
    if ($cardRefresh) {
      // #4310 refreshed card: products and plays rendered by their own partial
      include __DIR__ . '/_product_card_products_refresh.php';
    } else {
    $cpt = 1; // To display "+"
    foreach ($result['products'] as $subkey => $item) {
      if ($cpt > 1) { ?>
        <svg class="w-100 mb-2" width="260" height="15" viewBox="0 0 260 30" fill="none"
          xmlns="http://www.w3.org/2000/svg">
          <rect x="128" width="4" height="30" fill="#1F438C" />
          <rect x="115" y="13" width="30" height="4" fill="#1F438C" />
        </svg>
      <?php } ?>
      <?php
      // Display brand name only if 1st product , and also 2dn result if multi brand result
      $productTitles = $result['result_summary']['product_titles'][$item['brand_name']];
      if (($cpt == 1 || ($cpt == 2 && $params['id'] == 'view_multi_brand')) && $params['options']['display_operator_in_product_name'] !== false) { ?>
        <div class="my-2 text-center" style="height: 30px">
          <img src="<?= \AstelSDK\Utils\URL::cdnImageResize($item['brand_logo'], 340) ?>" alt="<?= $item['brand_name'] ?>" style="max-height:24px;"
            title="<?= $productTitles ?>">

        </div>
      <?php } ?>
      <?php if ($item['product_sheet_url'] != '') {
      ?>
        <a class="gtm-product-detail-link" href="<?= $item['product_sheet_url'] ?>"
          title="<?= $item['brand_name']; ?> <?= $item['name'] ?>" <?= ($params['product_link_in_new_tab'] == true ? ' target="_blank"' : '') ?> data-name="<?= $item['name'] ?>"
          data-brand="<?= $item['brand_name'] ?>">
        <?php } ?>
        <h3 class="px-1 d-flex underlineWhenHovered text-<?= $item['brand_slug']; ?>"
          style="font-size: 1.1rem!important;<?= ($cpt == 1 ? 'min-height: 46px;' : '') ?>">
          <span class="font-weight-bold" style="1.2rem;"><?= self::getDisplayedProductCount($item) ?></span>
          <span class="text-<?= $item['brand_slug']; ?> mobile-underline">
            <?= $item['brand_name']; ?> <?= $item['short_name']; ?>
          </span>
        </h3>
        <?php if ($item['product_sheet_url'] != '') { ?>
        </a>
      <?php } ?>
      <div class="rounded-15 py-2 px-2 mb-2" style="background-color: <?= $item['brand_bg_color'] ?> ">
        <?php
        // PLAYS DESCRIPTION
        foreach ($item['plays'] as $k => $play) {
          // From $SharedView->formatProductForCard
          if ($play !== false) { ?>
            <div class="d-flex pb-1 align-items-center" style="line-height:25px;font-size:0.875rem;">
              <div class="mr-1" style="min-width:30px;">
                <?= $play['label'] ?>
              </div>
              <div class="product-plays fs100">
                <?= $play['details'] ?>
              </div>
            </div>
            <div class="position-relative toggleProductListingDetails__content sub-details-infos"
              style="padding-left:40px;">
              <?= $play['description'] ?>
            </div>
        <?php
          }
        } ?>

        <a href="#" onclick="toggleProductListingCards('<?= isset($params['id']) ? $params['id'] : '' ?>', this); return false;"
          role="button"
          aria-expanded="false"
          aria-controls="toggleProductListingDetails__content"
          class="d-block w-100 p-0 text-center text-blue toggleProductListingDetails">
          <span class="showDetails">
            <?= Translate::get('switch_details'); ?> <i class="astel-icon astel-icon-chevron-down"></i>
          </span>
          <span class="hideDetails d-none">
            <?= Translate::get('hide_details'); ?> <i class="astel-icon astel-icon-chevron-up"></i>
          </span>

        </a>
      </div>
    <?php
      $cpt++;
    }
    } // end of the original card products
    ?>

    <div class="results-price d-flex text-center flex-column justify-content-center mt-auto pt-1">
      <?php
      // QUALITY SCORE
      $showQualityStars = $params['options']['display_quality_stars'] ?? true;
      if ($showQualityStars && $result['result_summary']['quality_score'] != '') {
        $qualityScoreRaw = (int)Hash::get($result, 'result_summary.quality_score_raw', 0);
        $ratingCount = 0;
        foreach ($result['products'] as $fp) {
          $ratingCount += (int)Hash::get($fp, 'ratingCount', 0);
        }
        $ratingValue = $qualityScoreRaw > 0 ? max(1.0, min(5.0, round($qualityScoreRaw / 20, 1))) : 0;
      ?>
        <div class="cursor-pointer modalClick mb-2<?= $cardRefresh ? ' fs-sm' : '' ?>" data-toggle="modal" data-target="#modalQuality">
          <?= $result['result_summary']['quality_score']; ?>
          <?php if ($ratingValue > 0 && $ratingCount > 0): ?>
            <?= $ratingValue ?>/5 <span class="text-muted">(<?= $ratingCount ?>)</span>
          <?php endif; ?>
          <span class="cursor-pointer position-absolute ml-2">
            <i class="astel-icon astel-icon-info pl-2"></i>
          </span>
        </div>
      <?php }
      // PRICE
      ?>
      <p class="my-1" style="min-height: 60px; line-height: 20px">
        <?php echo $result['result_summary']['displayed_price']; ?>
      </p>
      <div class="setup-wrapper mb-2">
        <?php
        // #4310 refreshed card: no setup line when it is free (already said in the advantages block)
        if (!($cardRefresh && !empty($result['result_summary']['advantages']['setup_free']))) { ?>
          <div class="mb-0">
            <?php echo $result['result_summary']['setup']; ?>
          </div>
        <?php } ?>
        <?php
        // PRODUCT TOTAL SAVINGS
        if (!empty($result['result_summary']['products_total_savings']) && !$cardRefresh) { ?>
          <p class="total-savings modalClick hoverUnderline cursor-pointer mb-0" data-toggle="modal"
            data-target="#modalTotalSavings<?= $params['id'] ?>">
            <?= $result['result_summary']['products_total_savings'] ?>
            <?= $result['products']['total_savings'] ?>
            <span class="position-absolute">
              <i class="astel-icon astel-icon-info pl-2"></i>
            </span>
          </p>
        <?php } ?>
        <?php
        // MAX ACTIVATION TIME & INTERNET PLUG - Product details
        if ((!empty($result['result_summary']['plug']) || !empty($result['result_summary']['max_activation_time']))) { ?>
          <div class="position-relative sub-details-infos toggleProductListingDetails__content">
            <?php if (!empty($result['result_summary']['max_activation_time'])) { ?>
              <p class="fs087 my-1">
                <?= $result['result_summary']['max_activation_time']; ?>
              </p>
            <?php } ?>
            <?php if (!empty($result['result_summary']['phone_plug'])) { ?>
              <!-- <p class="mb-1"> -->
              <?= $result['result_summary']['phone_plug']; ?>
              <!-- </p> -->
            <?php } ?>
          </div>
        <?php } ?>
      </div>
      <?php
      // #4310 YOUR ADVANTAGES: operator promo + Astel cashback on top + total savings
      if ($cardRefresh && !empty($result['result_summary']['advantages'])) {
        $advantagesProductNames = [];
        foreach ($result['products'] as $advantagesProduct) {
          if (is_array($advantagesProduct)) {
            $advantagesProductNames[] = isset($advantagesProduct['short_name']) ? $advantagesProduct['short_name'] : '';
            $advantagesProductNames[] = isset($advantagesProduct['name']) ? $advantagesProduct['name'] : '';
          }
        }
        echo \AstelShared\SharedView::renderAdvantages(
          $result['result_summary']['advantages'],
          (isset($result['cashback_source']) ? $result['cashback_source'] : '') != 'None',
          $advantagesProductNames
        );
      } ?>
      <div class="my-1 d-flex gap-2">
        <div class="flex-grow-1">
          <?php // ORDER BUTTON 
          ?>
          <?= $result['result_summary']['order_button']; ?>
        </div>
      </div>
        <?php // CALL ME BUTTON
        
        $productCardId = isset($result['id']) ? $result['id'] : (isset($params['id']) ? $params['id'] . '_' . $key : 'card_' . $key);
        if (isset($SharedView)) {
          $productNames = [];
          $brands = ''; 
          $productUrls = [];
          foreach ($result['products'] as $_p) {
            if (!empty($_p['brand_name']) && !empty($_p['name'])) {
              $productNames[] = $_p['brand_name'] . ' ' . $_p['name'];
              $productUrls[] = $_p['product_sheet_url'] ?? '';
              $brands .= $_p['brand_name'] . ' + ';
            }
          }
          $productName = implode(' + ', $productNames);
          $productUrl = $productUrls[0] ?? '';
          $productsJson = json_encode(array_map(null, $productNames, $productUrls));
          $brands = rtrim($brands, ' + ');
          echo '<div class="mt-2 mt-md-1">';
          echo $SharedView->renderCallMeLink(
            $productCardId,
            $brands,
            $params['call_center_open'] ?? null,
            $productName,
            $productUrl,
            $productsJson
          );
         
          echo '</div>';
        }
         
        ?>
    </div>
  </div>
</div>