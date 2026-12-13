<?php
/**
 * "Next service in the Church year" line shown in the header.
 *
 * A PHP 8 port of the old "Next service" plugin (church-year/next-sunday.php by Martin Trusty),
 * keeping its calendar rules and wording. Day numbers are 0-based days of the year, as in the original.
 *
 * @package CLC_Classic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * English ordinal: 1st, 2nd, 3rd, 4th, 11th...
 *
 * @param int $n Number.
 * @return string
 */
function clc_classic_ordinal( $n ) {
	$n    = (int) $n;
	$last = $n % 100;
	if ( $last >= 11 && $last <= 13 ) {
		return $n . 'th';
	}
	switch ( $n % 10 ) {
		case 1:
			return $n . 'st';
		case 2:
			return $n . 'nd';
		case 3:
			return $n . 'rd';
	}
	return $n . 'th';
}

/**
 * Easter Sunday for a year (Gregorian, anonymous algorithm); avoids needing the calendar extension.
 *
 * @param int          $year Year.
 * @param DateTimeZone $tz   Time zone.
 * @return DateTimeImmutable
 */
function clc_classic_easter( $year, $tz ) {
	$a     = $year % 19;
	$b     = intdiv( $year, 100 );
	$c     = $year % 100;
	$d     = intdiv( $b, 4 );
	$e     = $b % 4;
	$f     = intdiv( $b + 8, 25 );
	$g     = intdiv( $b - $f + 1, 3 );
	$h     = ( 19 * $a + $b - $d - $g + 15 ) % 30;
	$i     = intdiv( $c, 4 );
	$k     = $c % 4;
	$l     = ( 32 + 2 * $e + 2 * $i - $h - $k ) % 7;
	$m     = intdiv( $a + 11 * $h + 22 * $l, 451 );
	$month = intdiv( $h + $l - 7 * $m + 114, 31 );
	$day   = ( ( $h + $l - 7 * $m + 114 ) % 31 ) + 1;
	return new DateTimeImmutable( sprintf( '%04d-%02d-%02d', $year, $month, $day ), $tz );
}

/**
 * Builds the old plugin's calendar for one year: day-of-year => service name.
 *
 * @param int $year Year.
 * @return array<int,string>
 */
function clc_classic_church_calendar( $year ) {
	$tz  = wp_timezone();
	$doy = static function ( $month, $day ) use ( $year, $tz ) {
		return (int) ( new DateTimeImmutable( sprintf( '%04d-%02d-%02d', $year, $month, $day ), $tz ) )->format( 'z' );
	};

	$cal    = array();
	$easter = (int) clc_classic_easter( $year, $tz )->format( 'z' );

	$septuagesima = $easter - 63;
	$trinity      = $easter + 56;
	$christmas    = $doy( 12, 25 );
	$christmas_n  = (int) ( new DateTimeImmutable( sprintf( '%04d-12-25', $year ), $tz ) )->format( 'N' );
	$advent       = $christmas - ( $christmas_n + 28 );
	$reformation  = $doy( 10, 31 );
	$thanksgiving = (int) ( new DateTimeImmutable( 'fourth thursday of november ' . $year, $tz ) )->format( 'z' );

	$cal[ $easter - 70 ] = 'Last Sunday after Epiphany';
	$cal[ $easter - 63 ] = 'Septuagesima';
	$cal[ $easter - 56 ] = 'Sexagesima';
	$cal[ $easter - 49 ] = 'Quinquagesima';
	$cal[ $easter - 46 ] = 'Ash Wednesday';
	$cal[ $easter - 42 ] = 'Invocavit';
	$cal[ $easter - 39 ] = '2nd Midweek Lenten Service';
	$cal[ $easter - 35 ] = 'Reminiscere';
	$cal[ $easter - 32 ] = '3rd Midweek Lenten Service';
	$cal[ $easter - 28 ] = 'Oculi';
	$cal[ $easter - 25 ] = '4th Midweek Lenten Service';
	$cal[ $easter - 21 ] = 'Laetare';
	$cal[ $easter - 18 ] = '5th Midweek Lenten Service';
	$cal[ $easter - 14 ] = 'Judica';
	$cal[ $easter - 11 ] = '6th Midweek Lenten Service';
	$cal[ $easter - 7 ]  = 'Palmarum';
	$cal[ $easter - 3 ]  = 'Maundy Thursday';
	$cal[ $easter - 2 ]  = 'Good Friday';
	$cal[ $easter ]      = 'Easter';
	$cal[ $easter + 7 ]  = 'Quasimodogeniti';
	$cal[ $easter + 14 ] = 'Misericordias Domini';
	$cal[ $easter + 21 ] = 'Jubilate';
	$cal[ $easter + 28 ] = 'Cantate';
	$cal[ $easter + 35 ] = 'Rogate';
	$cal[ $easter + 40 ] = 'Ascension Day';
	$cal[ $easter + 42 ] = 'Exaudi';
	$cal[ $easter + 49 ] = 'The Feast of Pentecost';
	$cal[ $easter + 56 ] = 'Trinity Sunday';
	$cal[ $thanksgiving ] = 'Thanksgiving Day';
	$cal[ $christmas - ( $christmas_n + 28 ) ] = 'Last Sunday after Trinity';
	$cal[ $christmas - ( $christmas_n + 21 ) ] = '1st Sunday in Advent';
	$cal[ $christmas - ( $christmas_n + 14 ) ] = '2nd Sunday in Advent';
	$cal[ $christmas - ( $christmas_n + 7 ) ]  = '3rd Sunday in Advent';
	$cal[ $christmas - $christmas_n ]          = '4th Sunday in Advent';
	$cal[ $doy( 12, 24 ) ] = 'Christmas Eve';
	$cal[ $christmas ]     = 'Christmas';
	$cal[ $doy( 12, 31 ) ] = 'New Years Eve';

	// First Sunday after Epiphany: a Sunday on day-of-year 1-7 (Jan 2-8), as in the original loop.
	$epiphany_sunday = 0;
	for ( $d = $doy( 1, 2 ); $d <= $doy( 1, 8 ); $d++ ) {
		$date = ( new DateTimeImmutable( sprintf( '%04d-01-01', $year ), $tz ) )->modify( '+' . $d . ' days' );
		if ( 'Sunday' === $date->format( 'l' ) ) {
			$cal[ $d ]       = '1st Sunday after Epiphany';
			$epiphany_sunday = $d;
		}
	}
	$es = 0;
	if ( 'Sunday' === ( new DateTimeImmutable( sprintf( '%04d-01-06', $year ), $tz ) )->format( 'l' ) ) {
		$cal[5] = 'The Epiphany of Our Lord';
		$es     = -1;
	}

	$tcount   = 1;
	$ecount   = 1;
	$last_day = $doy( 12, 31 );
	for ( $d = 0; $d <= $last_day; $d++ ) {
		$date = ( new DateTimeImmutable( sprintf( '%04d-01-01', $year ), $tz ) )->modify( '+' . $d . ' days' );
		if ( 'Sunday' === $date->format( 'l' ) && empty( $cal[ $d ] ) ) {
			if ( $d > $epiphany_sunday && $d < $septuagesima ) {
				$cal[ $d ] = clc_classic_ordinal( $es + $ecount + 1 ) . ' Sunday after Epiphany';
				++$ecount;
			} elseif ( $d > $trinity && $d < $advent ) {
				$cal[ $d ] = clc_classic_ordinal( $tcount ) . ' Sunday after Trinity';
				++$tcount;
			} else {
				$cal[ $d ] = 'Sunday Service';
			}
		}
	}

	if ( ! empty( $cal[ $reformation ] ) ) {
		$cal[ $reformation ] = 'Festival of the Reformation';
	} else {
		for ( $i = 1; $i <= 3; $i++ ) {
			if ( ! empty( $cal[ $reformation - $i ] ) ) {
				$cal[ $reformation - $i ] = 'Festival of the Reformation';
			}
			if ( ! empty( $cal[ $reformation + $i ] ) ) {
				$cal[ $reformation + $i ] = 'Festival of the Reformation';
			}
		}
	}

	return $cal;
}

/**
 * The header text, e.g. "3rd Sunday in Advent - December 13th".
 *
 * @return string
 */
function clc_classic_next_service() {
	$tz    = wp_timezone();
	$now   = new DateTimeImmutable( 'now', $tz );
	$year  = (int) $now->format( 'Y' );
	$today = (int) $now->format( 'z' );

	// Look ahead through this year, then the start of next year (the original looped forever after New Year's Eve).
	for ( $pass = 0; $pass < 2; $pass++ ) {
		$cal   = clc_classic_church_calendar( $year + $pass );
		$start = 0 === $pass ? $today : 0;
		$max   = max( array_keys( $cal ) );
		for ( $d = $start; $d <= $max + 1; $d++ ) {
			if ( ! empty( $cal[ $d ] ) ) {
				$date = ( new DateTimeImmutable( sprintf( '%04d-01-01', $year + $pass ), $tz ) )->modify( '+' . $d . ' days' );
				return $cal[ $d ] . ' - ' . $date->format( 'F jS' );
			}
		}
	}
	return '';
}
