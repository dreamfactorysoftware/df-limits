<?php

namespace DreamFactory\Core\Limit\Tests\Statistics;

use DreamFactory\Core\Limit\Http\Middleware\EvaluateLimits;
use DreamFactory\Core\Statistics\StatContext;
use PHPUnit\Framework\TestCase;

/**
 * A request rejected by a limit records the limit stop for request statistics.
 */
class LimitStopStatisticsTest extends TestCase
{
    protected function setUp(): void
    {
        if (!class_exists(StatContext::class)) {
            $this->markTestSkipped('The installed df-core has no request statistics.');
        }
        StatContext::reset();
    }

    protected function tearDown(): void
    {
        if (class_exists(StatContext::class)) {
            StatContext::reset();
        }
    }

    public function testMarkerRecordsTheLimitStop(): void
    {
        $mark = new \ReflectionMethod(EvaluateLimits::class, 'markLimitStop');
        $mark->invoke(null);

        $snap = StatContext::snapshot();
        $this->assertSame('limit', $snap['stop']);
        $this->assertFalse($snap['reached']);
    }

    public function testMarkerRunsOnlyWhenALimitIsExceeded(): void
    {
        $src = file_get_contents(dirname(__DIR__, 2) . '/src/Http/Middleware/EvaluateLimits.php');
        $branch = strpos($src, 'if (!empty($overLimit)) {');
        $call = strpos($src, 'static::markLimitStop();');

        $this->assertNotFalse($branch);
        $this->assertSame(1, substr_count($src, 'static::markLimitStop();'));
        $this->assertGreaterThan($branch, $call);
        $this->assertLessThan(strpos($src, 'new TooManyRequestsException', $branch), $call);
    }
}
