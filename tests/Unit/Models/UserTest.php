<?php

namespace Tests\Unit\Models;

use User;

final class UserTest extends ModelTestCase
{
    public function testRegisterHashesThePasswordAndDefaultsToMember(): void
    {
        $um = new User($this->pdo);
        $id = $um->register('New Person', 'new@foodly.com', 'password123');
        $u = $um->find_by_id($id);
        $this->assertSame('New Person', $u['name']);
        $this->assertSame('member', $u['role']);
        $this->assertNotSame('password123', $u['password_hash']);
        $this->assertTrue(password_verify('password123', $u['password_hash']));
        $this->assertNull($u['profile_picture']);
        $this->assertNull($u['remember_token']);
    }

    public function testRegisterWithExplicitRole(): void
    {
        $um = new User($this->pdo);
        $id = $um->register('Second Admin', 'admin2@foodly.com', 'password123', 'admin');
        $this->assertSame('admin', $um->find_by_id($id)['role']);
    }

    public function testEmailsAreUnique(): void
    {
        $this->expectException(\PDOException::class);
        (new User($this->pdo))->register('Copy', 'sara@foodly.com', 'password123');
    }

    public function testFindByEmailAndId(): void
    {
        $um = new User($this->pdo);
        $sara = $um->find_by_email('sara@foodly.com');
        $this->assertSame('Sara Ahmed', $sara['name']);
        $this->assertSame($sara, $um->find_by_id($sara['id']));
        $this->assertFalse($um->find_by_email('nobody@foodly.com'));
        $this->assertFalse($um->find_by_id(999999));
    }

    public function testUpdateProfileKeepsPictureUnlessGiven(): void
    {
        $um = new User($this->pdo);
        $um->update_profile(2, 'Sara A.', 'sara.a@foodly.com', '/media/7');
        $u = $um->find_by_id(2);
        $this->assertSame(['Sara A.', 'sara.a@foodly.com', '/media/7'], [$u['name'], $u['email'], $u['profile_picture']]);

        $um->update_profile(2, 'Sara B.', 'sara.b@foodly.com');
        $u = $um->find_by_id(2);
        $this->assertSame(['Sara B.', 'sara.b@foodly.com', '/media/7'], [$u['name'], $u['email'], $u['profile_picture']]);
    }

    public function testChangePassword(): void
    {
        $um = new User($this->pdo);
        $um->change_password(2, 'brand-new-pass');
        $hash = $um->find_by_id(2)['password_hash'];
        $this->assertTrue(password_verify('brand-new-pass', $hash));
        $this->assertFalse(password_verify('member123', $hash));
    }

    public function testRememberTokenIsStoredHashed(): void
    {
        $um = new User($this->pdo);
        $um->set_remember_token(2, 'raw-cookie-value');
        $this->assertSame(hash('sha256', 'raw-cookie-value'), $um->find_by_id(2)['remember_token']);
        $um->clear_remember_token(2);
        $this->assertNull($um->find_by_id(2)['remember_token']);
    }

    public function testListMembersExcludesAdmins(): void
    {
        $members = (new User($this->pdo))->list_members();
        $emails = array_column($members, 'email');
        sort($emails);
        $this->assertSame(['sara@foodly.com', 'tariq@foodly.com'], $emails);
        $this->assertArrayNotHasKey('password_hash', $members[0], 'never hand password hashes to the view');
    }

    public function testDeleteUserRemovesMemberAndEverythingTheyWrote(): void
    {
        $um = new User($this->pdo);
        // Sara (id 2) wrote 2 reviews and the seeded food post (which has Tariq's comment)
        $this->assertSame(2, $this->rows('reviews', 'user_id = 2'));
        $this->assertTrue($um->delete_user(2));
        $this->assertFalse($um->find_by_id(2));
        $this->assertSame(0, $this->rows('reviews', 'user_id = 2'));
        $this->assertSame(0, $this->rows('food_experience_posts', 'user_id = 2'));
        $this->assertSame(0, $this->rows('food_experience_comments', 'post_id = 1'), 'comments on her post go too');
    }

    public function testDeleteUserNeverDeletesAdmins(): void
    {
        $um = new User($this->pdo);
        $this->assertFalse($um->delete_user(1));
        $this->assertNotFalse($um->find_by_id(1));
        $this->assertFalse($um->delete_user(999999));
    }
}
