<?php

use App\Models\Activity;
use App\Models\Link;
use Carbon\Carbon;

class ExpiryTest extends TestCase
{
    public function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array
     */
    private function authHeader(): array
    {
        return ['HTTP_Authorization' => 'Basic '.$this->user->basicAuthString];
    }

    /**
     * A link belonging to the test user that expired a minute ago, with activity.
     *
     * @return Link
     */
    private function createExpiredLink(): Link
    {
        $link = Link::factory()->create([
            'user_id'    => $this->user->id,
            'expires_at' => Carbon::now()->subMinute(),
        ]);

        Activity::factory()->create([
            'user_id' => $this->user->id,
            'link_id' => $link->id,
            'action'  => 'Create',
        ]);

        return $link;
    }

    /**
     * @group Expiry
     */
    public function testCreateLinkWithExpiry()
    {
        Carbon::setTestNow('2026-07-05 12:00:00');

        $this->post('/create', [
            'long_url'   => 'http://www.my-valid-url.com',
            'expires_in' => 1440,
        ], $this->authHeader());

        $this->seeStatusCode(201);
        $this->seeJson(['expires' => '2026-07-06 12:00:00']);
    }

    /**
     * @group Expiry
     */
    public function testCreateLinkWithoutExpiry()
    {
        $this->post('/create', [
            'long_url' => 'http://www.my-valid-url.com',
        ], $this->authHeader());

        $this->seeStatusCode(201);
        $this->seeJson(['expires' => null]);
    }

    /**
     * @group Expiry
     */
    public function testInvalidExpiryIsRejected()
    {
        foreach ([0, 525601, 'abc'] as $expiresIn) {
            $this->post('/create', [
                'long_url'   => 'http://www.my-valid-url.com',
                'expires_in' => $expiresIn,
            ], $this->authHeader());

            $this->seeStatusCode(422);
        }
    }

    /**
     * @group Expiry
     */
    public function testLinkStopsRedirectingOnceExpired()
    {
        $link = Link::factory()->create([
            'user_id'    => $this->user->id,
            'expires_at' => Carbon::now()->addHour(),
        ]);

        $this->get('/'.$link->short);
        $this->seeStatusCode(302);

        Carbon::setTestNow(Carbon::now()->addHours(2));

        $this->get('/'.$link->short);
        $this->seeStatusCode(404);
    }

    /**
     * @group Expiry
     */
    public function testExpiredLinkIsNotListed()
    {
        $expired = $this->createExpiredLink();

        $this->get('/links', $this->authHeader());

        $this->seeStatusCode(200);
        $this->assertCount($this->links->count(), json_decode($this->response->getContent()));
        $this->assertStringNotContainsString($expired->short, $this->response->getContent());
    }

    /**
     * @group Expiry
     */
    public function testExpiredLinkActivityIsNotListed()
    {
        $expired = $this->createExpiredLink();

        $this->get('/activity', $this->authHeader());

        $this->seeStatusCode(200);
        $this->assertCount($this->activity->count(), json_decode($this->response->getContent()));
        $this->assertStringNotContainsString($expired->short, $this->response->getContent());
    }

    /**
     * @group Expiry
     */
    public function testCannotFilterActivityByExpiredLink()
    {
        $expired = $this->createExpiredLink();

        $this->json('GET', '/activity', ['short_url' => $expired->short], $this->authHeader());

        $this->seeStatusCode(404);
    }

    /**
     * @group Expiry
     */
    public function testCannotDeleteExpiredLink()
    {
        $expired = $this->createExpiredLink();

        $this->json('DELETE', '/link', ['short_url' => $expired->short], $this->authHeader());

        $this->seeStatusCode(404);
    }

    /**
     * @group Expiry
     */
    public function testUnexpiredLinkIsReturnedAgain()
    {
        $data = [
            'long_url'   => 'http://www.my-valid-url.com',
            'expires_in' => 60,
        ];

        $this->post('/create', $data, $this->authHeader());
        $first = json_decode($this->response->getContent(), true)[0]['short'];

        $this->post('/create', $data, $this->authHeader());

        $this->seeStatusCode(200);
        $this->assertSame($first, json_decode($this->response->getContent(), true)[0]['short']);
    }

    /**
     * @group Expiry
     */
    public function testExpiredLinkIsReplacedWithANewOne()
    {
        $data = [
            'long_url'   => 'http://www.my-valid-url.com',
            'expires_in' => 60,
        ];

        $this->post('/create', $data, $this->authHeader());
        $first = json_decode($this->response->getContent(), true)[0]['short'];

        Carbon::setTestNow(Carbon::now()->addHours(2));

        $this->post('/create', $data, $this->authHeader());

        $this->seeStatusCode(201);
        $this->assertNotSame($first, json_decode($this->response->getContent(), true)[0]['short']);
    }

    /**
     * An expired link still holds its short code, so suggesting that code
     * gets a suffixed one rather than a duplicate-key error.
     *
     * @group Expiry
     */
    public function testExpiredLinksShortCodeIsNotReused()
    {
        Link::factory()->create([
            'user_id'    => $this->user->id,
            'short'      => 'promotion',
            'expires_at' => Carbon::now()->subMinute(),
        ]);

        $this->post('/create', [
            'long_url'  => 'http://www.third-valid-url.com',
            'short_url' => 'promotion',
        ], $this->authHeader());

        $this->seeStatusCode(201);
        $this->assertStringStartsWith('promotion_', json_decode($this->response->getContent(), true)[0]['short']);
    }
}
