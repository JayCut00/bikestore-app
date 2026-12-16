<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AppVersionTest extends TestCase
{
    use RefreshDatabase;

    private string $publicPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->publicPath = storage_path('framework/testing/public-'.uniqid());
        File::ensureDirectoryExists("{$this->publicPath}/build");
        $this->app->usePublicPath($this->publicPath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicPath);

        parent::tearDown();
    }

    public function test_page_and_api_report_the_same_version(): void
    {
        $version = $this->publishBuild('app-1.js');

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="app-version" content="'.$version.'">', false);
        $this->actingAs(User::factory()->create())
            ->getJson(route('api.v1.me'))
            ->assertOk()
            ->assertHeader('X-App-Version', $version);
    }

    public function test_api_reports_another_version_after_a_new_build(): void
    {
        $oldVersion = $this->publishBuild('app-1.js');
        $newVersion = $this->publishBuild('app-2.js');

        $this->assertNotSame($oldVersion, $newVersion);
        $this->actingAs(User::factory()->create())
            ->getJson(route('api.v1.me'))
            ->assertHeader('X-App-Version', $newVersion);
    }

    public function test_api_reports_no_version_without_a_finished_build(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('api.v1.me'))
            ->assertOk()
            ->assertHeaderMissing('X-App-Version');
    }

    public function test_api_reports_no_version_while_the_vite_dev_server_runs(): void
    {
        $this->publishBuild('app-1.js');
        File::put("{$this->publicPath}/hot", 'http://localhost:5173');

        $this->actingAs(User::factory()->create())
            ->getJson(route('api.v1.me'))
            ->assertOk()
            ->assertHeaderMissing('X-App-Version');
    }

    /**
     * Write a Vite manifest like "npm run build" does and return its hash.
     */
    private function publishBuild(string $scriptFile): string
    {
        $manifest = json_encode([
            'resources/css/app.css' => ['file' => 'assets/app.css', 'src' => 'resources/css/app.css', 'isEntry' => true],
            'resources/js/app.js' => ['file' => "assets/{$scriptFile}", 'src' => 'resources/js/app.js', 'isEntry' => true],
        ]);
        File::put("{$this->publicPath}/build/manifest.json", $manifest);

        return md5($manifest);
    }
}
