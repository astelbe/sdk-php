<?php

namespace AstelSDK\API;

use CakeUtility\Hash;

class Partner extends APIModel
{

  protected $customCacheTTL = 60;

  protected function getFirst(array $params = [])
  {
    $default_params = [
      '_embed' => 'last_ordered_products,call_center_open',
    ];
    $params = Hash::merge($default_params, $params);
    if (!empty($params['nocache'])) {
      $this->disableCache = true;
    }
    $query = $this->newQuery();

    $query->addGETParams($params);
    $query->setUrl('v2_00/partner/me');

    return $query->exec();
  }

  public function login(array $params = [])
  {
    $query = $this->newQuery();
    // POST: credentials must never appear in a URL (API Gateway, ALB and Apache access logs)
    $query->addPOSTParams($params);
    $query->setUrl('v2_00/partner/login');
    $response = $query->exec();
    //debug($response->getResultData()[0]);
    return $response->getResultData()[0];
  }
}
