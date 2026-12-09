<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\TemplateStylesExtender\Tests\Integration;

use MediaWiki\Extension\TemplateStyles\TemplateStylesContent;
use MediaWiki\Extension\TemplateStyles\TemplateStylesContentHandler;
use MediaWikiIntegrationTestCase;

abstract class TemplateStylesSanitizerTestCase extends MediaWikiIntegrationTestCase {

	/** @return array{bool,string,array} Accepted, output, and messages */
	protected function sanitizeStylesheet( string $css ): array {
		$handler = $this->getServiceContainer()->getContentHandlerFactory()
			->getContentHandler( 'sanitized-css' );
		$this->assertInstanceOf( TemplateStylesContentHandler::class, $handler );
		$status = $handler->sanitize( new TemplateStylesContent( $css ), [ 'minify' => false ] );
		$messages = $status->getMessages();
		return [ $messages === [], (string)$status->getValue(), $messages ];
	}
}
