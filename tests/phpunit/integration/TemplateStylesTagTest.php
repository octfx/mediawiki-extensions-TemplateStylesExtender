<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\TemplateStylesExtender\Tests\Integration;

use MediaWiki\Parser\ParserOptions;
use MediaWiki\Title\Title;
use MediaWikiIntegrationTestCase;

/**
 * @group TemplateStylesExtender
 * @group Database
 * @coversNothing
 */
class TemplateStylesTagTest extends MediaWikiIntegrationTestCase {

	public function testLegacyWrapclassIsIgnored(): void {
		// An upgraded wiki may still set this in LocalSettings.php.
		$this->overrideConfigValue( 'TemplateStylesExtenderEnableUnscopingSupport', true );
		$editor = $this->getTestSysop()->getUser();
		$src = 'TemplateStylesExtender test/styles.css';
		$host = Title::makeTitle( NS_MAIN, 'TemplateStylesExtender test host' );
		$tag = '<templatestyles src="' . $src . '" wrapclass="tse-legacy-wrap" />';

		$this->assertStatusOK( $this->editPage(
			Title::makeTitle( NS_TEMPLATE, $src ), '.foo { color: red }', '', NS_TEMPLATE, $editor
		) );
		$this->assertStatusOK( $this->editPage( $host, $tag, '', NS_MAIN, $editor ) );

		$output = $this->getServiceContainer()->getParserFactory()->create()
			->parse( $tag, $host, ParserOptions::newFromAnon() );

		$html = $output->getContentHolderText();
		$this->assertStringContainsString( '.mw-parser-output .foo{color:red}', $html );
		$this->assertStringNotContainsString( 'tse-legacy-wrap', $html );
		$this->assertStringNotContainsString( 'class="error"', $html );
	}
}
