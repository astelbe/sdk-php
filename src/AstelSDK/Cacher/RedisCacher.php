<?php

namespace AstelSDK\Cacher;

use CakeUtility\Hash;

class RedisCacher extends ACacher implements ICacher {
	
	/**
	 * Values are gzcompress'ed JSON (#4370): the API responses (product lists with embeds, up to ~2 MB) are
	 * ~7x smaller, for ~14 ms/MB of CPU on write (cache miss only, next to the API call) and ~4 ms/MB on read.
	 */
	const COMPRESSION_LEVEL = 6;
	const KEY_NAMESPACE = 'z_';
	
	protected $engine = null;
	
	public function __construct($params) {
		$host = Hash::get($params, 'host', '127.0.0.1');
		$port = Hash::get($params, 'port', '6379');
		$this->env_particle = Hash::get($params, 'env_particle', 'sdk_');
		
		$redis = new \Redis();
		if (!$redis->connect($host, $port)) {
			throw new \RuntimeException('Impossible to connect to the Redis caching server');
		}
		$this->engine = $redis;
	}
	
	public function add($key, $value, $ttl_seconds = 3600) {
		$value = json_encode($value);
		if (self::canCompress()) {
			$value = gzcompress($value, self::COMPRESSION_LEVEL);
		}
		
		return $this->engine->set($this->prefixedKey($key), $value, ['ex' => $ttl_seconds]);
	}
	
	public function get($key, $notFoundValue = null) {
		$value = $this->engine->get($this->prefixedKey($key));
		if ($value === false) {
			return $notFoundValue;
		}
		// Compressed value, or raw JSON written by a server without zlib
		if (self::canCompress()) {
			$uncompressed = @gzuncompress($value);
			if ($uncompressed !== false) {
				$value = $uncompressed;
			}
		}
		
		return json_decode($value, true);
	}
	
	/**
	 * Values are stored under their own namespace (KEY_NAMESPACE) so an SDK without compression never reads them
	 * (and the reverse) while servers are deployed one after the other.
	 *
	 * @param string $key
	 *
	 * @return string
	 */
	protected function prefixedKey($key) {
		return $this->env_particle . self::KEY_NAMESPACE . $key;
	}
	
	protected static function canCompress() {
		return function_exists('gzcompress');
	}
	
	public function delete($key) {
		return false;
		// TODO: Implement delete() method.
	}
	
	public function keys($path = '') {
		return [];
		// TODO: Implement keys() method.
	}
	
	public function testConnection() {
		$this->add('test', 'test2');
		
		return $this->get('test') === 'test2';
	}
}