<?php
/**
 * Single point where the active data provider is chosen. Swapping to IMDb
 * later means adding a case here — nowhere else.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Http;

defined( 'ABSPATH' ) || exit;

class Provider_Factory {

	public static function make(): Provider_Interface {
		// Only TMDb is implemented today; the switch exists for future providers.
		return new TMDb_Provider();
	}
}
