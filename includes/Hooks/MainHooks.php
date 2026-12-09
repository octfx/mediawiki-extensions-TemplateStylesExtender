<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\TemplateStylesExtender\Hooks;

use LogicException;
use MediaWiki\Context\RequestContext;
use MediaWiki\Extension\TemplateStylesExtender\TemplateStylesExtender;
use MediaWiki\Hook\ParserFirstCallInitHook;
use MediaWiki\MainConfigNames;
use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Parser\PPFrame;
use MediaWiki\ResourceLoader\Module;
use MediaWiki\Revision\RevisionRecord;
use MediaWiki\Title\Title;
use MediaWiki\User\UserIdentity;

/**
 * phpcs:disable MediaWiki.NamingConventions.LowerCamelFunctionsName.FunctionName
 */
class MainHooks implements ParserFirstCallInitHook {

	/**
	 * @inheritDoc
	 */
	public function onParserFirstCallInit( $parser ) {
		$delegate = null;
		$delegate = $parser->setHook(
			'templatestyles',
			static function (
				?string $text, array $params, Parser $parser, PPFrame $frame
			) use ( &$delegate ): string {
				if ( $delegate === null ) {
					throw new LogicException( 'TemplateStyles must register its tag handler first.' );
				}
				return self::handleTag( $text, $params, $parser, $frame, $delegate );
			}
		);
	}

	/**
	 * This is a wrapper for <templatestyles> tags,
	 * that allows unscoping of css for users with 'editinterface' permissions
	 *
	 * Note this is a potentially expensive operation, as a lookup for the user of the current revision is done.
	 * The unscoping will only happen, if the editor of the current revision has the rights to do so
	 */
	private static function handleTag(
		?string $text, array $params, Parser $parser, PPFrame $frame, callable $delegate
	): string {
		// The parser passes null for a self-closing `<templatestyles />`, which is the
		// normal usage. TemplateStyles ignores the tag content but expects a string.
		$text ??= '';

		$getOutput = static fn () => $delegate( $text, $params, $parser, $frame );
		$options = self::getParserOptions( $parser );

		if (
			!isset( $params['wrapclass'] ) ||
			$options === null ||
			!TemplateStylesExtender::getConfigValue( 'TemplateStylesExtenderEnableUnscopingSupport' ) ||
			!self::canUnscopeWithSiteCssPolicy( $options )
		) {
			return $getOutput();
		}

		$services = MediaWikiServices::getInstance();

		$title = self::getTitle( $frame );
		$rev = self::getRevision( $services, $title );

		// Should not happen
		if ( $rev === null ) {
			return $getOutput();
		}

		$user = self::getUserIdentity( $rev );
		// Should not happen
		if ( $user === null ) {
			return $getOutput();
		}

		if ( !self::isUserAllowedToUnscope( $services, $user ) ) {
			return self::formatTagError(
				$parser,
				'templatestylesextender-unscoping-no-permission'
			) . $getOutput();
		}

		$wrapClass = $options->getWrapOutputClass();
		$options->setOption( 'wrapclass', $params['wrapclass'] );

		$out = $getOutput();
		$options->setOption( 'wrapclass', $wrapClass );

		return $out;
	}

	private static function getParserOptions( Parser $parser ): ?ParserOptions {
		return $parser->getOptions();
	}

	private static function canUnscopeWithSiteCssPolicy( ParserOptions $options ): bool {
		$outputPage = RequestContext::getMain()->getOutput();
		$messageMayBeReusedOnRestrictedPages = $options->getInterfaceMessage();
		$siteCssAllowedOnRestrictedPages = $outputPage->getConfig()->get(
			MainConfigNames::AllowSiteCSSOnRestrictedPages
		);

		return ( !$messageMayBeReusedOnRestrictedPages || $siteCssAllowedOnRestrictedPages ) &&
			$outputPage->getAllowedModules( Module::TYPE_STYLES ) >= Module::ORIGIN_USER_SITEWIDE;
	}

	private static function getTitle( PPFrame $frame ): Title {
		return $frame->getTitle();
	}

	private static function getRevision(
		MediaWikiServices $services,
		Title $title
	): ?RevisionRecord {
		return $services->getRevisionLookup()->getRevisionByTitle( $title );
	}

	private static function getUserIdentity( RevisionRecord $rev ): ?UserIdentity {
		return $rev->getUser();
	}

	private static function isUserAllowedToUnscope(
		MediaWikiServices $services,
		UserIdentity $user
	): bool {
		$permissionManager = $services->getPermissionManager();
		$permission = TemplateStylesExtender::getConfigValue( 'TemplateStylesExtenderUnscopingPermission' );

		return $permissionManager->userHasRight( $user, $permission );
	}

	/**
	 * Format an error in the `<templatestyles>` tag
	 *
	 * @param Parser $parser
	 * @param string $key Message key
	 * @param string|int|float ...$params Message parameters
	 * @return string HTML
	 */
	private static function formatTagError( Parser $parser, string $key, ...$params ): string {
		$parser->addTrackingCategory( 'templatestyles-page-error-category' );
		return '<strong class="error">' .
			wfMessage( $key, ...$params )->inContentLanguage()->parse() .
			'</strong>';
	}
}
