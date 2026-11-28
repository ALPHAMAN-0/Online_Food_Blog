<?php

namespace Tests\Unit\Models;

use DbSessionHandler;

// MVC/config/session_handler.php: sessions stored in MySQL (SESSION_DRIVER=db)
final class DbSessionHandlerTest extends ModelTestCase
{
    private function handler(int $lifetime = 3600): DbSessionHandler
    {
        return new DbSessionHandler($this->pdo, $lifetime);
    }

    public function testOpenAndCloseAlwaysSucceed(): void
    {
        $h = $this->handler();
        $this->assertTrue($h->open('', 'PHPSESSID'));
        $this->assertTrue($h->close());
    }

    public function testUnknownSessionReadsEmpty(): void
    {
        $this->assertSame('', $this->handler()->read('no-such-session'));
        $this->assertFalse($this->handler()->validateId('no-such-session'));
    }

    public function testWriteThenRead(): void
    {
        $h = $this->handler();
        $data = 'user_id|i:2;name|s:10:"Sara Ahmed";';
        $this->assertTrue($h->write('sess1', $data));
        $this->assertSame($data, $h->read('sess1'));
        $this->assertTrue($h->validateId('sess1'));
    }

    public function testWriteOverwrites(): void
    {
        $h = $this->handler();
        $h->write('sess2', 'a|i:1;');
        $h->write('sess2', 'a|i:2;');
        $this->assertSame('a|i:2;', $h->read('sess2'));
        $this->assertSame(1, $this->rows('app_sessions', 'id = ?', ['sess2']));
    }

    public function testBinarySafe(): void
    {
        $h = $this->handler();
        $data = "x|s:4:\"\x00\xff\xfe\x01\";";
        $h->write('sess3', $data);
        $this->assertSame($data, $h->read('sess3'));
    }

    public function testDestroy(): void
    {
        $h = $this->handler();
        $h->write('sess4', 'a|i:1;');
        $this->assertTrue($h->destroy('sess4'));
        $this->assertSame('', $h->read('sess4'));
        $this->assertTrue($h->destroy('never-existed'));
    }

    public function testExpiredSessionsAreIgnoredAndCollected(): void
    {
        $h = $this->handler(600);
        $h->write('fresh', 'a|i:1;');
        $this->pdo->exec("INSERT INTO app_sessions (id, data, last_activity) VALUES ('stale', 'a|i:2;', " . (time() - 7200) . ")");

        $this->assertSame('', $h->read('stale'), 'too old to be used');
        $this->assertFalse($h->validateId('stale'));

        $this->assertSame(1, $h->gc(600));
        $this->assertSame(0, $this->rows('app_sessions', "id = 'stale'"));
        $this->assertSame(1, $this->rows('app_sessions', "id = 'fresh'"));
    }

    public function testUpdateTimestampKeepsASessionAlive(): void
    {
        $h = $this->handler(600);
        $this->pdo->exec("INSERT INTO app_sessions (id, data, last_activity) VALUES ('idle', 'a|i:1;', " . (time() - 500) . ")");
        $this->assertTrue($h->updateTimestamp('idle', 'a|i:1;'));
        $this->assertGreaterThanOrEqual(time() - 2, (int)$this->pdo->query("SELECT last_activity FROM app_sessions WHERE id = 'idle'")->fetchColumn());
        $this->assertSame('a|i:1;', $h->read('idle'));
    }
}
