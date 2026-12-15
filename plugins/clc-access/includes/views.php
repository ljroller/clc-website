<?php
/**
 * What the Access roles screen draws. Every change is a POST form with its own nonce, carried out by routing.php.
 *
 * @package CLC_Access
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Draw the page for this address. */
function clc_access_render() {
	if ( ! clc_access_can_open() ) {
		clc_access_head( 'Access roles', '' );
		echo '<div class="wrap narrow clc-acc-body"><p>Your account cannot manage access roles.</p></div>';
		return;
	}
	$uid   = get_current_user_id();
	$error = get_transient( 'clc_access_err_' . $uid );
	$keep  = get_transient( 'clc_access_keep_' . $uid );
	$keep  = is_array( $keep ) ? $keep : array();
	delete_transient( 'clc_access_err_' . $uid );
	delete_transient( 'clc_access_keep_' . $uid );

	$item    = sanitize_key( (string) get_query_var( 'clc_access_role' ) );
	$notices = clc_access_notice_html();
	if ( $error ) {
		$notices .= '<div class="clc-acc-notice is-bad" role="alert"><p>' . esc_html( (string) $error ) . '</p></div>';
	}
	$reason = clc_access_not_ready_reason();
	if ( '' !== $reason ) {
		$notices .= '<div class="clc-acc-notice is-bad"><p>' . esc_html( 'Roles cannot be changed from here right now, so you can look but not change anything. ' . $reason ) . '</p></div>';
	}

	if ( '' === $item ) {
		clc_access_view_list( $notices );
		return;
	}
	if ( 'new' === $item ) {
		clc_access_view_new( $notices, $error ? $keep : array() );
		return;
	}
	$info = clc_access_role( $item );
	if ( ! $info ) {
		clc_access_head( 'Role not found', '', clc_access_url(), 'Access roles' );
		echo '<div class="wrap narrow clc-acc-body"><p>That role could not be found. It may have been deleted.</p></div>';
		return;
	}
	if ( get_query_var( 'clc_access_add' ) ) {
		clc_access_view_add( $info, $notices, $error ? $keep : array() );
		return;
	}
	clc_access_view_role( $info, $notices );
}

/**
 * The page head, in the theme's listing style.
 *
 * @param string $title      Heading.
 * @param string $lede       Line under it.
 * @param string $back_url   Where the eyebrow link goes ('' for none).
 * @param string $back_label Eyebrow link text.
 * @param string $pill       A small label after the heading.
 */
function clc_access_head( $title, $lede, $back_url = '', $back_label = '', $pill = '' ) {
	echo '<header class="listing-head clc-acc-head"><div class="wrap narrow">';
	if ( '' !== $back_url ) {
		echo '<p class="eyebrow"><a href="' . esc_url( $back_url ) . '">&larr; ' . esc_html( $back_label ) . '</a></p>';
	} else {
		echo '<p class="eyebrow">Manage</p>';
	}
	echo '<h1>' . esc_html( $title ) . ( '' !== $pill ? ' <span class="clc-acc-pill">' . esc_html( $pill ) . '</span>' : '' ) . '</h1>';
	if ( '' !== $lede ) {
		echo '<p class="lede">' . esc_html( $lede ) . '</p>';
	}
	echo '</div></header>';
}

/** @return string The "done" message after a change, as HTML. */
function clc_access_notice_html() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	$done = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
	$n    = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
	$name = isset( $_GET['name'] ) ? sanitize_text_field( wp_unslash( $_GET['name'] ) ) : '';
	// phpcs:enable
	$messages = array(
		'made'    => 'Made the role here and in Keycloak. Now you can give it to people.',
		'powers'  => 'Saved. People with this role have these powers straight away.',
		'added'   => 'Gave the role to ' . clc_access_plural( $n ) . '. It works for them straight away.',
		'fixed'   => 'Fixed: the role is now the same here and in Keycloak.',
		'removed' => 'Took the role away. It no longer works for them.',
		'deleted' => 'Deleted the role "' . $name . '".',
	);
	return isset( $messages[ $done ] ) ? '<div class="clc-acc-notice is-good" role="status"><p>' . esc_html( $messages[ $done ] ) . '</p></div>' : '';
}

/**
 * The open tag and hidden fields of one of the screen's forms.
 *
 * @param string $action  Form action.
 * @param string $role    Role it is about ('' for none).
 * @param string $confirm Question asked before sending ('' for none).
 * @param string $class   Form class.
 * @param string $to      Address the form posts to ('' for this page).
 * @return string
 */
function clc_access_form( $action, $role = '', $confirm = '', $class = 'clc-acc-form', $to = '' ) {
	$onsubmit = '' !== $confirm ? ' onsubmit="return window.confirm(' . esc_attr( wp_json_encode( $confirm ) ) . ');"' : '';
	$to       = '' !== $to ? $to : clc_access_url( '' !== $role ? $role : ( 'create_role' === $action ? 'new' : '' ) );
	$out      = '<form method="post" class="' . esc_attr( $class ) . '" action="' . esc_url( $to ) . '"' . $onsubmit . '>';
	$out     .= wp_nonce_field( 'clc_access_' . $action, 'clc_access_nonce', true, false );
	$out     .= '<input type="hidden" name="clc_access_action" value="' . esc_attr( $action ) . '">';
	if ( '' !== $role ) {
		$out .= '<input type="hidden" name="clc_access_role" value="' . esc_attr( $role ) . '">';
	}
	return $out;
}

/**
 * Tick boxes for the powers.
 *
 * @param string[] $ticked Ticked keys.
 * @param bool     $locked Shown only.
 * @return string
 */
function clc_access_power_boxes( $ticked, $locked = false ) {
	$out = '<div class="clc-acc-checks">';
	foreach ( clc_access_power_list() as $key => $power ) {
		$id   = 'clc-acc-power-' . $key;
		$out .= '<label class="clc-acc-check" for="' . esc_attr( $id ) . '">';
		$out .= '<input type="checkbox" id="' . esc_attr( $id ) . '" name="clc_access_powers[]" value="' . esc_attr( $key ) . '"'
			. checked( in_array( $key, (array) $ticked, true ), true, false ) . ( $locked ? ' disabled' : '' ) . '>';
		$out .= '<span><strong>' . esc_html( $power['label'] ) . '</strong><span class="clc-acc-dim">' . esc_html( $power['blurb'] ) . '</span></span>';
		$out .= '</label>';
	}
	return $out . '</div>';
}

/**
 * What a role may do, in words.
 *
 * @param array $info Role.
 * @return string
 */
function clc_access_powers_text( $info ) {
	if ( $info['builtin'] ) {
		return 'Everything on this screen: make, change and delete roles, and give or take away any role, Conference admin included';
	}
	$names = clc_access_power_names( clc_access_role_powers( $info['role'] ) );
	return '' !== $names ? $names : 'Sign in and read the site, nothing more';
}

/**
 * The list of every role.
 *
 * @param string $notices Notices HTML.
 */
function clc_access_view_list( $notices ) {
	$lede = clc_access_can_manage()
		? 'What officers may do on this site once they sign in, kept in step with Keycloak. Every member of a conference congregation can already sign in and read the site; a role adds more.'
		: 'You can give and take away the roles made here. Conference admin, and making or changing roles, stay with Conference admins.';
	clc_access_head( 'Access roles', $lede );
	echo '<div class="wrap narrow clc-acc-body">';
	echo $notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.

	if ( clc_access_can_manage() && clc_access_ready() ) {
		echo '<p class="clc-acc-actions"><a class="button" href="' . esc_url( clc_access_url( 'new' ) ) . '">Make a role</a></p>';
	}

	$roles = clc_access_roles();
	if ( ! $roles ) {
		echo '<p class="clc-acc-dim">There are no access roles yet.</p></div>';
		return;
	}
	echo '<ul class="clc-acc-list">';
	foreach ( $roles as $info ) {
		echo '<li class="clc-acc-item"><a class="clc-acc-item-link" href="' . esc_url( clc_access_url( $info['role'] ) ) . '">';
		echo '<span class="clc-acc-item-title">' . esc_html( $info['label'] );
		if ( $info['builtin'] ) {
			echo ' <span class="clc-acc-pill">Built in</span>';
		}
		echo '</span>';
		echo '<span class="clc-acc-item-meta">' . esc_html( clc_access_plural( $info['count'] ) ) . '</span>';
		echo '<span class="clc-acc-item-meta">' . esc_html( clc_access_powers_text( $info ) ) . '</span>';
		echo '</a></li>';
	}
	echo '</ul></div>';
}

/**
 * Make a role.
 *
 * @param string $notices Notices HTML.
 * @param array  $keep    What was typed before an error.
 */
function clc_access_view_new( $notices, $keep ) {
	clc_access_head( 'Make a role', 'The role is made on this site and in Keycloak together. Once it is made you can give it to people.', clc_access_url(), 'Access roles' );
	echo '<div class="wrap narrow clc-acc-body">';
	echo $notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	if ( ! clc_access_can_manage() ) {
		echo '<p>Only a Conference admin can make roles.</p></div>';
		return;
	}
	if ( ! clc_access_ready() ) {
		echo '</div>';
		return;
	}
	echo '<section class="clc-acc-panel">';
	echo clc_access_form( 'create_role' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	echo '<p class="clc-acc-field"><label for="clc-acc-name">Role name</label>';
	echo '<input type="text" id="clc-acc-name" name="clc_access_name" value="' . esc_attr( (string) ( $keep['name'] ?? '' ) ) . '" maxlength="40" required autocomplete="off">';
	echo '<small>For example "Secretary" or "Devotion writers". 2 to 40 characters. It cannot be renamed later.</small></p>';
	echo '<fieldset class="clc-acc-fieldset"><legend>What people with this role may do</legend>';
	echo clc_access_power_boxes( (array) ( $keep['powers'] ?? array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	echo '<p class="clc-acc-dim">Everyone who can sign in can already read the site. Running the site, pages and people\'s accounts stay with administrators, so they are not offered.</p>';
	echo '</fieldset>';
	echo '<p class="clc-acc-actions"><button type="submit" class="button">Make the role</button> <a class="button ghost" href="' . esc_url( clc_access_url() ) . '">Cancel</a></p>';
	echo '</form></section></div>';
}

/**
 * A role's page: powers, people, delete.
 *
 * @param array  $info    Role.
 * @param string $notices Notices HTML.
 */
function clc_access_view_role( $info, $notices ) {
	$role    = $info['role'];
	$ready   = clc_access_ready();
	$manage  = clc_access_can_manage();
	$made    = array_keys( clc_access_made() );
	$may_add = $ready && clc_access_may_change_holder( $manage, clc_access_can_assign(), $role, $made, false, true );

	clc_access_head(
		$info['label'],
		$info['builtin'] ? 'Built into the site. Its Keycloak group is "' . $info['group'] . '".' : 'Made on this screen. Its Keycloak group is "' . $info['group'] . '".',
		clc_access_url(),
		'Access roles',
		$info['builtin'] ? 'Built in' : ''
	);
	echo '<div class="wrap narrow clc-acc-body">';
	echo $notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.

	// Powers.
	echo '<section class="clc-acc-panel"><h2>What people with this role may do</h2>';
	if ( ! $info['builtin'] && $manage ) {
		echo clc_access_form( 'save_powers', $role ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		echo clc_access_power_boxes( clc_access_role_powers( $role ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		echo '<p class="clc-acc-actions"><button type="submit" class="button">Save powers</button></p></form>';
	} else {
		echo '<p>' . esc_html( clc_access_powers_text( $info ) . '.' ) . '</p>';
	}
	echo '</section>';

	// People.
	$people = clc_access_people( $role );
	$rows   = $people['rows'];
	$kc_ok  = ! is_wp_error( $people['error'] );
	echo '<section class="clc-acc-panel"><div class="clc-acc-panel-head"><h2>' . esc_html( 'People with this role (' . count( $rows ) . ')' ) . '</h2>';
	if ( $may_add ) {
		echo '<a class="button" href="' . esc_url( clc_access_url( $role, true ) ) . '">Give it to people</a>';
	}
	echo '</div>';
	if ( ! $kc_ok && $ready ) {
		echo '<div class="clc-acc-notice is-bad"><p>' . esc_html( 'Keycloak could not be read just now, so this list shows this site only. ' . $people['error']->get_error_message() ) . '</p></div>';
	}
	if ( ! $rows ) {
		echo '<p class="clc-acc-dim">Nobody has this role yet.</p>';
	} else {
		echo '<ul class="clc-acc-list">';
		foreach ( $rows as $email => $row ) {
			clc_access_person_row( $role, (string) $email, $row, $ready && $kc_ok );
		}
		echo '</ul>';
	}
	echo '</section>';

	// Delete.
	if ( ! $info['builtin'] && $manage && $ready ) {
		echo '<section class="clc-acc-danger">';
		if ( ! $rows && $kc_ok ) {
			echo '<p class="clc-acc-dim">Nobody has this role. Deleting it removes it from this site and from Keycloak.</p>';
			echo clc_access_form( 'delete_role', $role, 'Delete the role "' . $info['label'] . '"?' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			echo '<button type="submit" class="button clc-acc-btn-danger">Delete this role</button></form>';
		} else {
			echo '<p class="clc-acc-dim">To delete this role, first take it away from everyone who has it.</p>';
		}
		echo '</section>';
	}
	echo '</div>';
}

/**
 * One person holding a role, with Fix and Remove where the person signed in may use them.
 *
 * @param string $role       WordPress role.
 * @param string $email      Their email.
 * @param array  $row        user, on_site, in_keycloak.
 * @param bool   $can_change Keycloak is readable and changeable.
 */
function clc_access_person_row( $role, $email, $row, $can_change ) {
	$user    = $row['user'];
	$name    = $user ? $user->display_name : $email;
	$is_self = $user && get_current_user_id() === (int) $user->ID;
	$admin   = $user && clc_access_target_protected( $user->roles, is_super_admin( $user->ID ) );
	$notes   = array( $email );
	if ( $is_self ) {
		$notes[] = 'you';
	}
	if ( $admin ) {
		$notes[] = 'site administrator, not changed here';
	}
	if ( ! $row['in_keycloak'] && $row['on_site'] && $can_change ) {
		$notes[] = 'only on this site, not in Keycloak';
	} elseif ( $row['in_keycloak'] && ! $row['on_site'] ) {
		$notes[] = $user ? 'only in Keycloak, not on this site' : 'only in Keycloak, with no account on this site yet';
	}

	$manage   = clc_access_can_manage();
	$assign   = clc_access_can_assign();
	$made     = array_keys( clc_access_made() );
	$may_take = $can_change && ! $admin && clc_access_may_change_holder( $manage, $assign, $role, $made, $is_self, false );
	$may_give = $can_change && ! $admin && clc_access_may_change_holder( $manage, $assign, $role, $made, $is_self, true );

	echo '<li class="clc-acc-item clc-acc-person"><div class="clc-acc-item-main">';
	echo '<span class="clc-acc-item-title">' . esc_html( $name ) . '</span>';
	echo '<span class="clc-acc-item-meta">' . esc_html( implode( ' · ', $notes ) ) . '</span>';
	echo '</div>';
	if ( $may_take || $may_give ) {
		echo '<div class="clc-acc-item-actions">';
		if ( $may_give && ( ! $row['in_keycloak'] || ! $row['on_site'] ) ) {
			if ( $user ) {
				echo clc_access_form( 'fix_person', $role, '', 'clc-acc-inline' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
				echo '<input type="hidden" name="clc_access_users[]" value="' . (int) $user->ID . '">';
			} else {
				echo clc_access_form( 'add_email', $role, '', 'clc-acc-inline' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
				echo '<input type="hidden" name="clc_access_email" value="' . esc_attr( $email ) . '">';
				echo '<input type="hidden" name="clc_access_fix" value="1">';
			}
			echo '<button type="submit" class="button clc-acc-small" aria-label="' . esc_attr( 'Give ' . $name . ' this role in both places' ) . '">Fix</button></form>';
		}
		if ( $may_take ) {
			echo clc_access_form( 'remove_person', $role, 'Take this role away from ' . $name . '?', 'clc-acc-inline' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			echo '<input type="hidden" name="clc_access_email" value="' . esc_attr( $email ) . '">';
			echo '<button type="submit" class="button ghost clc-acc-small" aria-label="' . esc_attr( 'Take this role away from ' . $name ) . '">Remove</button></form>';
		}
		echo '</div>';
	}
	echo '</li>';
}

/**
 * Give a role to people: by email, or picked from the conference's accounts.
 *
 * @param array  $info    Role.
 * @param string $notices Notices HTML.
 * @param array  $keep    What was typed or ticked before an error.
 */
function clc_access_view_add( $info, $notices, $keep ) {
	$role = $info['role'];
	clc_access_head( 'Give ' . $info['label'] . ' to people', 'It works for them straight away, here and in Keycloak.', clc_access_url( $role ), $info['label'] );
	echo '<div class="wrap narrow clc-acc-body">';
	echo $notices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.

	if ( ! clc_access_ready() ) {
		echo '</div>';
		return;
	}
	if ( ! clc_access_may_change_holder( clc_access_can_manage(), clc_access_can_assign(), $role, array_keys( clc_access_made() ), false, true ) ) {
		echo '<p>' . esc_html( CLC_ACCESS_ADMIN_ROLE === $role ? 'Only a Conference admin can give Conference admin.' : 'You cannot give this role.' ) . '</p></div>';
		return;
	}

	// By email.
	echo '<section class="clc-acc-panel"><h2>Add by email</h2>';
	echo '<p class="clc-acc-dim">For someone who has not signed in here yet. They must be able to sign in: a member of one of the conference\'s congregations, or let into "Conference site" in Keycloak. Their account here is made for them.</p>';
	echo clc_access_form( 'add_email', $role, '', 'clc-acc-form', clc_access_url( $role, true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	echo '<p class="clc-acc-field"><label for="clc-acc-email">Email they sign in with</label>';
	echo '<input type="email" id="clc-acc-email" name="clc_access_email" value="' . esc_attr( (string) ( $keep['email'] ?? '' ) ) . '" required autocomplete="off" inputmode="email"></p>';
	echo '<p class="clc-acc-actions"><button type="submit" class="button">Look up and add</button></p></form></section>';

	// From the accounts here.
	$search     = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a search box.
	$ticked     = array_map( 'intval', (array) ( $keep['users'] ?? array() ) );
	$candidates = clc_access_candidates( $role, $search );

	echo '<section class="clc-acc-panel" id="clc-acc-pick"><h2>Pick from people who have signed in</h2>';
	echo '<form method="get" class="clc-acc-search" action="' . esc_url( clc_access_url( $role, true ) ) . '" role="search">';
	echo '<label for="clc-acc-filter">Filter by name</label><div class="clc-acc-search-row">';
	echo '<input type="search" id="clc-acc-filter" name="q" value="' . esc_attr( $search ) . '" autocomplete="off" placeholder="Type a name">';
	echo '<button type="submit" class="button ghost">Filter</button></div></form>';

	if ( ! $candidates ) {
		echo '<p class="clc-acc-dim">' . esc_html( '' !== $search ? 'Nobody matches that name.' : 'There is nobody else here who can be given this role. Use Add by email above.' ) . '</p></section></div>';
		return;
	}
	echo clc_access_form( 'add_people', $role, '', 'clc-acc-form', clc_access_url( $role, true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	echo '<ul class="clc-acc-picks">';
	foreach ( $candidates as $user ) {
		$text = strtolower( $user->display_name . ' ' . $user->user_email );
		echo '<li><label class="clc-acc-pick" data-clc-text="' . esc_attr( $text ) . '">';
		echo '<input type="checkbox" name="clc_access_users[]" value="' . (int) $user->ID . '"' . checked( in_array( (int) $user->ID, $ticked, true ), true, false ) . '>';
		echo '<span><strong>' . esc_html( $user->display_name ) . '</strong><span class="clc-acc-dim">' . esc_html( $user->user_email ) . '</span></span>';
		echo '</label></li>';
	}
	echo '</ul>';
	echo '<p class="clc-acc-dim clc-acc-none" hidden>Nobody matches that name.</p>';
	echo '<p class="clc-acc-actions"><button type="submit" class="button">Add the people ticked</button> <a class="button ghost" href="' . esc_url( clc_access_url( $role ) ) . '">Cancel</a></p>';
	echo '</form></section></div>';
}
