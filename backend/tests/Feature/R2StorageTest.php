<?php

namespace Tests\Feature;

use Aws\CommandInterface;
use Aws\Result;
use GuzzleHttp\Promise\FulfilledPromise;
use Illuminate\Support\Facades\Storage;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

class R2StorageTest extends TestCase
{
    public function test_uploads_to_r2_without_unsupported_acl_headers(): void
    {
        $uploadedCommand = null;

        config([
            'filesystems.disks.r2.key' => 'test-key',
            'filesystems.disks.r2.secret' => 'test-secret',
            'filesystems.disks.r2.bucket' => 'test-bucket',
            'filesystems.disks.r2.endpoint' => 'https://account.r2.cloudflarestorage.com',
            'filesystems.disks.r2.url' => 'https://assets.example.test',
            'filesystems.disks.r2.handler' => static function (
                CommandInterface $command,
                ?RequestInterface $request,
            ) use (&$uploadedCommand): FulfilledPromise {
                $uploadedCommand = $command;

                return new FulfilledPromise(new Result(['ETag' => '"test-etag"']));
            },
        ]);

        $this->assertTrue(Storage::disk('r2')->put('uploads/test.txt', 'test content'));

        $this->assertNotNull($uploadedCommand);
        $this->assertSame('PutObject', $uploadedCommand->getName());
        $this->assertFalse(isset($uploadedCommand['ACL']));
    }
}
