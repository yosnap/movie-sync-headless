<?php
/**
 * Uninstall cleanup. Completed in Phase 07 (respects the "purge on uninstall"
 * toggle saved in Settings during Phase 01 — uninstall.php has no interactive
 * UI, so the decision must be made ahead of time via that toggle).
 *
 * @package MovieSyncHeadless
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
