<?php
/**
 * Tests for telling a timeout from other request errors.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Tests\Unit;

use AgentWelcome\Rendering\Renderer;
use PHPUnit\Framework\TestCase;

final class RenderTimeoutTest extends TestCase {

	/**
	 * @dataProvider messages
	 */
	public function test_knows_a_timeout( string $message, bool $expected ): void {
		$this->assertSame( $expected, Renderer::is_timeout( $message ) );
	}

	/**
	 * @return array<string, array{string, bool}>
	 */
	public function messages(): array {
		return array(
			'curl'          => array( 'cURL error 28: Operation timed out after 30001 milliseconds with 0 bytes received', true ),
			'curl connect'  => array( 'cURL error 28: Connection timed out after 30000 milliseconds', true ),
			'without curl'  => array( 'fsocket timed out', true ),
			'refused'       => array( 'cURL error 7: Failed to connect to example.com port 443', false ),
			'another code'  => array( 'cURL error 280: unknown', false ),
		);
	}
}
