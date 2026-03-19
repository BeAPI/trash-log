<?php

namespace BEAPI\Trash_Log;

/**
 * The purpose of the API class is to have the basic reusable methods like :
 *  - Template include
 *  - Template searcher
 *  - Date formatting
 *
 * You can put here all of the tools you use in the project but not
 * limited to an object or a context.
 * It's recommended to use static methods for simple accessing to the methods
 * and stick to the non context methods
 *
 * Class API
 *
 * @package BEAPI\Trash_Log
 */
class Helpers {

	/**
	 * Use the trait
	 */
	use Singleton;

	/**
	 * Locate template in the theme or plugin if needed
	 *
	 * @param string $tpl : the tpl name, add automatically .php at the end of the file
	 *
	 * @return bool|string
	 */
	public static function locate_template( string $tpl ) {
		if ( empty( $tpl ) ) {
			return false;
		}

		$path = apply_filters( 'beapi_helpers_locate_template_templates', [ 'views/' . TRASH_LOG_VIEWS_FOLDER_NAME . '/' . $tpl . '.php' ], $tpl, __NAMESPACE__ );

		$located = locate_template( $path, false, false );
		if ( ! empty( $located ) ) {
			return $located;
		}

		if ( is_file( TRASH_LOG_DIR . 'views/' . $tpl . '.php' ) ) {
			return ( TRASH_LOG_DIR . 'views/' . $tpl . '.php' );
		}

		return false;
	}

	/**
	 * Include the template given
	 *
	 * @param string $tpl : the template name to load
	 *
	 * @return bool
	 */
	public static function include_template( string $tpl ): bool {
		if ( empty( $tpl ) ) {
			return false;
		}

		$tpl_path = self::locate_template( $tpl );
		if ( false === $tpl_path ) {
			return false;
		}

		include $tpl_path;

		return true;
	}

	/**
	 * Load the template given and return a view to be render
	 *
	 * @param string $tpl : the template name to load
	 *
	 * @return \Closure|false
	 */
	public static function load_template( string $tpl ) {
		if ( empty( $tpl ) ) {
			return false;
		}

		$tpl_path = self::locate_template( $tpl );
		if ( false === $tpl_path ) {
			return false;
		}

		return static function ( $data ) use ( $tpl_path ) {
			if ( ! is_array( $data ) ) {
				$data = [ 'data' => $data ];
			}

			// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
			extract( $data, EXTR_OVERWRITE );
			include $tpl_path;
		};
	}

	/**
	 * Render a view
	 *
	 * @param string $tpl : the template's name
	 * @param array $data : the template's data
	 */
	public static function render( string $tpl, $data = [] ): void {
		$view = self::load_template( $tpl );
		if ( false !== $view ) {
			$view( $data );
		}
	}

	/**
	 * Transform a date to a given format if possible
	 *
	 * @param string $date        : date to transform
	 * @param string $from_format : the from date format
	 * @param string $to_format   : the format to transform in
	 *
	 * @return string the date formatted
	 */
	public static function format_date( string $date, string $from_format, string $to_format ): string {
		$date = \DateTime::createFromFormat( $from_format, $date );
		if ( false === $date ) {
			return '';
		}

		return self::datetime_i18n( $to_format, $date );
	}

	/**
	 * Format on i18n
	 *
	 * @param string $format
	 * @param \DateTime $date
	 *
	 * @return string
	 */
	public static function datetime_i18n( string $format, \DateTime $date ): string {
		return date_i18n( $format, $date->format( 'U' ) );
	}

	/**
	 * Get estimated database size for an option value.
	 *
	 * @since 1.0.0
	 *
	 * @param string $option_name The option name.
	 * @return string Formatted size in human readable format, or empty string if option doesn't exist.
	 */
	public static function get_network_option_size( string $option_name ): string {
		if ( empty( $option_name ) ) {
			return '';
		}

		global $wpdb;

		if ( is_multisite() ) {
			$value = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT meta_value FROM {$wpdb->sitemeta} WHERE meta_key = %s AND site_id = %d",
					$option_name,
					get_current_network_id()
				)
			);
		} else {
			$value = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
					$option_name
				)
			);
		}

		if ( empty( $value ) ) {
			return '';
		}

		$size = strlen( $value );

		return $size > 0 ? size_format( $size, 1 ) : '';
	}
}
