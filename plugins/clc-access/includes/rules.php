<?php
/**
 * The Access roles screen's decisions, with no WordPress in them, so they can be tested on their own
 * (tests/php/clc-access/run.php): role and group naming, which powers exist and what they give, who may give or take
 * which role, and the self-lockout guard.
 *
 * @package CLC_Access
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The built-in WordPress role (clc-keycloak's conference profile names the same one). */
const CLC_ACCESS_ADMIN_ROLE = 'clc_conference-admin';

/** Make, delete and change roles; give and take any role, Conference admin included. */
const CLC_ACCESS_CAP_MANAGE = 'clc_manage_access_roles';

/** Give and take roles made on the screen only. */
const CLC_ACCESS_CAP_ASSIGN = 'clc_assign_officers';

/** Every WordPress role made on the screen starts with this. */
const CLC_ACCESS_ROLE_PREFIX = 'conference_';

/** Every Keycloak group made on the screen starts with this (clc-keycloak checks the same). */
const CLC_ACCESS_GROUP_PREFIX = 'Conference access: ';

/**
 * The powers a role made on the screen can be given: key => label, blurb, caps.
 * "Publish posts" brings "Write posts" with it (see clc_access_caps_for_powers()). The Manage area (plugin clc-manage)
 * opens its tabs from these capabilities.
 *
 * @return array<string,array{label:string,blurb:string,caps:string[]}>
 */
function clc_access_power_list() {
	return array(
		'assign'  => array(
			'label' => 'Assign officers',
			'blurb' => 'Open this screen and give or take away the roles made here. Not Conference admin, and they cannot make, delete or change roles.',
			'caps'  => array( CLC_ACCESS_CAP_ASSIGN ),
		),
		'write'   => array(
			'label' => 'Write posts',
			'blurb' => 'Write devotions and other posts in the Manage area and upload files for them. They save drafts and ask someone who can publish to put them on the site.',
			'caps'  => array( 'edit_posts', 'upload_files' ),
		),
		'publish' => array(
			'label' => 'Publish posts',
			'blurb' => 'Publish and schedule devotions and posts, and change any post, including ones already on the site. Includes Write posts.',
			'caps'  => array( 'publish_posts', 'edit_published_posts', 'edit_others_posts' ),
		),
		'pages'   => array(
			'label' => 'Change pages',
			'blurb' => 'Change the text of the site\'s pages (such as the Directory) in the Manage area, and upload files for them. Not make or delete pages.',
			'caps'  => array( 'edit_pages', 'edit_published_pages', 'edit_others_pages', 'edit_private_pages', 'read_private_pages', 'upload_files' ),
		),
	);
}

/**
 * Capabilities a role made on the screen may never hold, whatever the list above says: running the site, managing
 * accounts, making or deleting pages, deleting other people's posts, and the screen's own top power.
 *
 * @return string[]
 */
function clc_access_denied_caps() {
	return array(
		'manage_options', 'activate_plugins', 'install_plugins', 'edit_plugins', 'update_plugins', 'delete_plugins',
		'switch_themes', 'edit_themes', 'install_themes', 'update_themes', 'delete_themes', 'edit_theme_options', 'customize',
		'edit_users', 'create_users', 'delete_users', 'list_users', 'promote_users', 'remove_users', 'add_users',
		'unfiltered_html', 'unfiltered_upload', 'edit_files', 'update_core', 'export', 'import', 'manage_network',
		'manage_sites', 'manage_network_users', 'manage_network_options', 'edit_dashboard', 'delete_site',
		'publish_pages', 'delete_pages', 'delete_others_pages', 'delete_published_pages', 'delete_private_pages',
		'delete_others_posts', 'edit_private_posts', 'delete_private_posts',
		'moderate_comments', 'manage_categories', 'manage_links',
		CLC_ACCESS_CAP_MANAGE,
	);
}

/**
 * Only known power keys, each once, in the list's order. "publish" brings "write".
 *
 * @param mixed $keys Ticked keys.
 * @return string[]
 */
function clc_access_clean_powers( $keys ) {
	$keys = array_map( 'strval', is_array( $keys ) ? $keys : array() );
	if ( in_array( 'publish', $keys, true ) ) {
		$keys[] = 'write';
	}
	$out = array();
	foreach ( array_keys( clc_access_power_list() ) as $key ) {
		if ( in_array( $key, $keys, true ) ) {
			$out[] = $key;
		}
	}
	return $out;
}

/**
 * The capabilities a made role holds for these powers: read, plus each power's caps, never a denied one.
 *
 * @param mixed $keys Ticked keys.
 * @return string[]
 */
function clc_access_caps_for_powers( $keys ) {
	$list = clc_access_power_list();
	$caps = array( 'read' );
	foreach ( clc_access_clean_powers( $keys ) as $key ) {
		$caps = array_merge( $caps, $list[ $key ]['caps'] );
	}
	return array_values( array_unique( array_diff( $caps, clc_access_denied_caps() ) ) );
}

/**
 * The powers a role holds: those whose every capability it has.
 *
 * @param array $capabilities WordPress role capabilities, cap => bool.
 * @return string[]
 */
function clc_access_powers_from_caps( $capabilities ) {
	$capabilities = is_array( $capabilities ) ? $capabilities : array();
	$out          = array();
	foreach ( clc_access_power_list() as $key => $power ) {
		$all = true;
		foreach ( $power['caps'] as $cap ) {
			if ( empty( $capabilities[ $cap ] ) ) {
				$all = false;
				break;
			}
		}
		if ( $all ) {
			$out[] = $key;
		}
	}
	return $out;
}

/**
 * A role name as typed, tidied and checked: 2 to 40 letters, numbers, spaces and & ' ( ) . , -, not already used.
 *
 * @param string   $label Typed name.
 * @param string[] $taken Names in use (WordPress role names and roles made here), any case.
 * @return array{label:string,error:string}
 */
function clc_access_check_label( $label, $taken = array() ) {
	$label = trim( (string) preg_replace( '/\s+/u', ' ', (string) $label ) );
	$len   = function_exists( 'mb_strlen' ) ? mb_strlen( $label ) : strlen( $label );
	$error = '';
	if ( '' === $label ) {
		$error = 'Please give the role a name.';
	} elseif ( $len < 2 || $len > 40 ) {
		$error = 'A role name needs 2 to 40 characters.';
	} elseif ( ! preg_match( "/^[\\p{L}\\p{N}][\\p{L}\\p{N} &'().,-]*$/u", $label ) ) {
		$error = 'A role name can use letters, numbers, spaces and & \' ( ) . , - only.';
	} elseif ( 0 === stripos( $label, 'conference access' ) || 0 === strcasecmp( $label, 'administrator' ) ) {
		$error = 'Please choose another name.';
	} else {
		foreach ( (array) $taken as $name ) {
			if ( 0 === strcasecmp( (string) $name, $label ) ) {
				$error = 'There is already a role called "' . $label . '".';
				break;
			}
		}
	}
	return array(
		'label' => '' === $error ? $label : '',
		'error' => $error,
	);
}

/**
 * The slug part of a WordPress role name: lower case a-z, 0-9 and single hyphens, at most 40 characters, "role" if empty.
 *
 * @param string $label Role name.
 * @return string
 */
function clc_access_slug( $label ) {
	$text = (string) $label;
	if ( class_exists( 'Normalizer' ) ) {
		$norm = Normalizer::normalize( $text, Normalizer::FORM_D );
		$text = false === $norm ? $text : (string) preg_replace( '/\p{Mn}+/u', '', $norm );
	}
	$text = strtolower( $text );
	$text = (string) preg_replace( '/[^a-z0-9]+/', '-', $text );
	$text = trim( substr( trim( $text, '-' ), 0, 40 ), '-' );
	return '' !== $text ? $text : 'role';
}

/**
 * A new WordPress role name for a label: conference_<slug>, with -2, -3 ... when taken.
 *
 * @param string   $label Role name.
 * @param string[] $taken WordPress role names already in use.
 * @return string
 */
function clc_access_role_name_for( $label, $taken = array() ) {
	$base = CLC_ACCESS_ROLE_PREFIX . clc_access_slug( $label );
	$name = $base;
	$n    = 2;
	while ( in_array( $name, (array) $taken, true ) ) {
		$name = $base . '-' . $n++;
	}
	return $name;
}

/**
 * The Keycloak group for a role made on the screen.
 *
 * @param string $label Role name.
 * @return string
 */
function clc_access_group_name_for( $label ) {
	return CLC_ACCESS_GROUP_PREFIX . (string) $label;
}

/**
 * Is this a role the screen made (by its WordPress role name)?
 *
 * @param string $role WordPress role.
 * @return bool
 */
function clc_access_is_made_role_name( $role ) {
	return 1 === preg_match( '/^' . preg_quote( CLC_ACCESS_ROLE_PREFIX, '/' ) . '[a-z0-9][a-z0-9-]*$/', (string) $role );
}

/**
 * May this person open the screen?
 *
 * @param bool $can_manage Holds clc_manage_access_roles.
 * @param bool $can_assign Holds clc_assign_officers.
 * @return bool
 */
function clc_access_may_open( $can_manage, $can_assign ) {
	return (bool) $can_manage || (bool) $can_assign;
}

/**
 * May this person make or delete roles, or change a role's powers?
 *
 * @param bool $can_manage Holds clc_manage_access_roles.
 * @return bool
 */
function clc_access_may_shape_roles( $can_manage ) {
	return (bool) $can_manage;
}

/**
 * May this person give ($giving true) or take away a role from someone?
 *   - administrator: never, by anyone;
 *   - Conference admin: only with clc_manage_access_roles;
 *   - a role made on the screen: with either power; with clc_assign_officers alone, never to oneself (no self-promotion);
 *   - any other role: never.
 *
 * @param bool     $can_manage Holds clc_manage_access_roles.
 * @param bool     $can_assign Holds clc_assign_officers.
 * @param string   $role       WordPress role being given or taken.
 * @param string[] $made       WordPress roles made on the screen.
 * @param bool     $is_self    The person changed is the one doing it.
 * @param bool     $giving     Giving (true) or taking away (false).
 * @return bool
 */
function clc_access_may_change_holder( $can_manage, $can_assign, $role, $made, $is_self = false, $giving = true ) {
	$role = (string) $role;
	if ( 'administrator' === $role ) {
		return false;
	}
	if ( CLC_ACCESS_ADMIN_ROLE === $role ) {
		return (bool) $can_manage;
	}
	if ( ! in_array( $role, (array) $made, true ) || ! clc_access_is_made_role_name( $role ) ) {
		return false;
	}
	if ( $can_manage ) {
		return true;
	}
	if ( ! $can_assign ) {
		return false;
	}
	return ! ( $is_self && $giving );
}

/**
 * Is the person to be changed one the screen never touches? Administrators (and network admins) are never changed.
 *
 * @param string[] $roles    Their WordPress roles.
 * @param bool     $is_super They are a network super admin.
 * @return bool
 */
function clc_access_target_protected( $roles, $is_super = false ) {
	return (bool) $is_super || in_array( 'administrator', (array) $roles, true );
}

/**
 * Do these roles let someone open the screen?
 *
 * @param string[] $roles     WordPress roles.
 * @param array    $role_caps WordPress role => capabilities (cap => bool).
 * @return bool
 */
function clc_access_roles_open_screen( $roles, $role_caps ) {
	foreach ( (array) $roles as $role ) {
		$caps = isset( $role_caps[ $role ] ) && is_array( $role_caps[ $role ] ) ? $role_caps[ $role ] : array();
		if ( ! empty( $caps[ CLC_ACCESS_CAP_MANAGE ] ) || ! empty( $caps[ CLC_ACCESS_CAP_ASSIGN ] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * The self-lockout guard for taking a role away. '' when it may go ahead, otherwise why not:
 *   'self' - it would shut the person doing it out of this screen;
 *   'last' - it would leave nobody at all who can open this screen.
 *
 * @param string[] $target_roles Their WordPress roles now.
 * @param string   $role         The role being taken away.
 * @param array    $role_caps    WordPress role => capabilities (cap => bool).
 * @param bool     $is_self      They are the person doing it.
 * @param int      $others       How many other people can open the screen (administrators count).
 * @return string
 */
function clc_access_removal_blocked( $target_roles, $role, $role_caps, $is_self, $others ) {
	$target_roles = array_values( (array) $target_roles );
	if ( ! in_array( (string) $role, $target_roles, true ) || ! clc_access_roles_open_screen( $target_roles, $role_caps ) ) {
		return '';
	}
	$after = array_values( array_diff( $target_roles, array( (string) $role ) ) );
	if ( clc_access_roles_open_screen( $after, $role_caps ) ) {
		return '';
	}
	if ( $is_self ) {
		return 'self';
	}
	return (int) $others > 0 ? '' : 'last';
}

/**
 * Do these capabilities keep wp-admin and the toolbar? Only administrators (manage_options): writers, publishers and
 * officers work in the Manage area (Lee, 2026-12-15).
 *
 * @param array $has cap => bool; only manage_options counts.
 * @return bool
 */
function clc_access_keeps_wp_admin( $has ) {
	return ! empty( $has['manage_options'] );
}

/**
 * Where someone lands after signing in: the page they came from, else home.
 *
 * @param string $requested The address asked for when sign-in started ('' when none).
 * @param string $home      The home page address.
 * @return string
 */
function clc_access_landing( $requested, $home ) {
	$requested = trim( (string) $requested );
	return '' !== $requested ? $requested : (string) $home;
}
