<?php

namespace AstelSDK\Model;

use CakeUtility\Hash;

class ProductCompare extends SDKModel {
	
	const ORDER_PRICE = 'price';
	const ORDER_QUALITY = 'quality';
	const ORDER_QUALITY_PRICE = 'qualityprice';
	const ORDER_DELAY = 'delay';
	
	// Max products per API request (v2_00/product paginate max_limit)
	const PRODUCTS_PER_REQUEST = 50;
	
	protected $associated_instance_name = '\AstelSDK\API\ProductCompare';
	
	public function similarProductsSetParams(array $product) {
		$Product = Product::getInstance();
		if ($Product->isType($product, 'M')) {
			$isMedium = 0;
			$isHeavy = 0;
			$isHeavyInt = 0;
			// only the smallest usage type for this param
			$isSmall = (int)$Product->isUsageType($product, 'M', Product::CONSUMER_TYPE_SMALL);
			if ($isSmall == 0) {
				$isMedium = (int)$Product->isUsageType($product, 'M', Product::CONSUMER_TYPE_MEDIUM);
				if ($isMedium == 0) {
					$isHeavy = (int)$Product->isUsageType($product, 'M', Product::CONSUMER_TYPE_HEAVY);
					if ($isHeavy == 0) {
						$isHeavyInt = (int)$Product->isUsageType($product, 'M', Product::CONSUMER_TYPE_HEAVYINT);
						
					}
				}
			}
			$this->paramMobile(true, $isSmall, $isMedium, $isHeavy, $isHeavyInt);
		}
		if ($Product->isType($product, 'F')) {
			if ($Product->isUsageType($product, 'F', Product::CONSUMER_TYPE_MEDIUM)) {
				$this->paramFix(true, Product::CONSUMER_TYPE_MEDIUM);
			}
			elseif ($Product->isUsageType($product, 'F', Product::CONSUMER_TYPE_HEAVY)) {
				$this->paramFix(true, Product::CONSUMER_TYPE_HEAVY);
			} 
			elseif ($Product->isUsageType($product, 'F', Product::CONSUMER_TYPE_HEAVYINT)) {
				$this->paramFix(true, Product::CONSUMER_TYPE_HEAVYINT);
			} 
		}
		if ($Product->isType($product, 'I')) {
			if ($Product->isUsageType($product, 'I', Product::CONSUMER_TYPE_MEDIUM)) {
				$this->paramInternet(true, Product::CONSUMER_TYPE_MEDIUM);
			} elseif ($Product->isUsageType($product, 'I', Product::CONSUMER_TYPE_HEAVY)) {
				$this->paramInternet(true, Product::CONSUMER_TYPE_HEAVY);
			} elseif ($Product->isUsageType($product, 'I', Product::CONSUMER_TYPE_HEAVYINT)) {
				$this->paramInternet(true, Product::CONSUMER_TYPE_HEAVYINT);
			}
		}
		if ($Product->isType($product, 'T')) {
			$this->paramTv(true);
		}
	}
	
	/**
	 * Keep only results composed by 1 single product
	 */
	public function resultsExtractOnly1ProductResult(array $results, $paramFindProduct = []) {
		$Product = Product::getInstance();
		unset($paramFindProduct['tag_ids']); // tag_ids causes no results...

		// Product id of each result made of a single product, in the results order
		$productIDs = [];
		foreach ($results as $result) {
			if ($result['number_products'] == 1) {
				$productIDs[] = array_keys($result['product_ids'])[0];
			}
		}
		if (empty($productIDs)) {
			return [];
		}

		// One request per chunk of ids instead of 2 requests per product (#4370: ~80 sequential API calls for a city page)
		$products = [];
		foreach (array_chunk(array_values(array_unique($productIDs)), self::PRODUCTS_PER_REQUEST) as $chunkIDs) {
			$params = $paramFindProduct;
			$params['id'] = $chunkIDs;
			$params['count'] = count($chunkIDs);
			$found = $Product->find('all', $params);
			if (!empty($found)) {
				foreach ($found as $product) {
					$products[$product['id']] = $product;
				}
			}
		}

		$extracted = [];
		foreach ($results as $result) {
			if ($result['number_products'] == 1) {
				$product_id = array_keys($result['product_ids'])[0];
				// Some product may be escape because of the restricted brand per partner
				if (isset($products[$product_id])) {
					$extracted[] = [
						'product' => $products[$product_id],
						'result' => $result,
					];
				}
			}
		}
		return $extracted;
	}

}