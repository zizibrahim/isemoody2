<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'local' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', 'root' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          'Wx=, ,;a%{Bk)1|>K=IP+r<~v@(eGP*M4npHl.v%]G)^ZILWiw4w:S[1Lkd@L56a' );
define( 'SECURE_AUTH_KEY',   '9ee>!GRb-K)$w9<K6 [#O)W<SJ&#,koR6~I8MV4*e+F$dy{F(C}g[dSzi3bUU1u1' );
define( 'LOGGED_IN_KEY',     'PCR<3*fe&)5F)0g>@b%B~*obqeb|+utw6Ox5y.fJN7eEb]@y eeq>EX.uI?FH}=6' );
define( 'NONCE_KEY',         'ALm/KhteNDqYLVBGNeE2YfNJY]_ltAioR%khl_wNb&5G)1BF~&|.|>LvyDH7_#Vd' );
define( 'AUTH_SALT',         'g{/Mg>7,2Uab&4]O~Z+o,G^J$ju(`I&{f: K.{1/u9mSLJ^_]gJQSpdjGGT9oa[K' );
define( 'SECURE_AUTH_SALT',  '/NS&-SVdXXW%hNC]/2uUc[,p{(q5{IszWNlhmevgS,rD;e;fQ2:6RC5w0UuD^Y5+' );
define( 'LOGGED_IN_SALT',    '}n[Kv:d$!KG;kFB|-~fY *8VA0!P5+ELyvNc=Jr&?fjaYGz)m.UlpoC(oc%D#RZ]' );
define( 'NONCE_SALT',        '^A~(WK?=##Qtxdqy{{gB>^YTW9TCP63!&aEmgpL-NMfN,E/66UJfrwgSugyx3Tka' );
define( 'WP_CACHE_KEY_SALT', 'g|2]P_35!_W}y}GuK%v$cZLzlGfS^$BJ}!hZX52js 180^s]cS+re!%T|VO&:Kc0' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'iljmo_';


/* Add any custom values between this line and the "stop editing" line. */



/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'WP_ENVIRONMENT_TYPE', 'local' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
