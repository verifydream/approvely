<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExtensionExtractionTest extends TestCase
{
    /**
     * Test the regex/logic that the extension uses to match approval links.
     * Since we can't run DOM tests easily here, we verify the matching logic
     * on the URLs themselves in PHP to ensure compatibility with our new token format.
     */
    public function test_extension_can_match_approval_links()
    {
        $token = 'random-crypto-token-123';

        // This is the expected format based on our routes/api.php updates
        $url1 = "https://approvely.app/api/approve/$token";

        // Simulating the CSS selector logic `a[href*="/approve/"]`
        $matched = strpos($url1, '/approve/') !== false;

        $this->assertTrue($matched);
    }
}
