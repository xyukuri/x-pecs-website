<?php

/**
 * Encapsulates account lookup and creation.
 */
final class UserRepository
{
    private PDO $database;

    public function __construct(PDO $database)
    {
        $this->database = $database;
    }

    /** Finds an account by the unique email address. */
    public function findByEmail(string $email): ?array
    {
        $statement = $this->database->prepare("SELECT * FROM users WHERE email = ?");
        $statement->execute([$email]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    /** Supports signing in with either the username or email field. */
    public function findByUsernameOrEmail(string $identity): ?array
    {
        $statement = $this->database->prepare(
            "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1"
        );
        $statement->execute([$identity, $identity]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    /** Looks up an account by its internal ID. */
    public function find(int $id): ?array
    {
        $statement = $this->database->prepare("SELECT * FROM users WHERE id = ?");
        $statement->execute([$id]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    /** Stores a customer account with a one-way password hash. */
    public function create(string $name, string $username, string $email, string $password): void
    {
        $statement = $this->database->prepare(
            "INSERT INTO users (name, username, email, password, role) VALUES (?, ?, ?, ?, 'customer')"
        );
        $statement->execute([
            $name,
            $username,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    /** Returns admin accounts without exposing their password hashes to the page. */
    public function allAdmins(): array
    {
        return $this->database->query(
            "SELECT id, name, username, email, role, created_at
             FROM users WHERE role IN ('admin', 'super_admin') ORDER BY username"
        )->fetchAll();
    }

    /** Creates a regular admin account; the super-admin role is provisioned separately. */
    public function createAdmin(string $name, string $username, string $email, string $password): void
    {
        $statement = $this->database->prepare(
            "INSERT INTO users (name, username, email, password, role) VALUES (?, ?, ?, ?, 'admin')"
        );
        $statement->execute([$name, $username, $email, password_hash($password, PASSWORD_DEFAULT)]);
    }

    /** Removes a regular admin but leaves super-admin accounts untouched. */
    public function removeAdmin(int $id): void
    {
        $statement = $this->database->prepare(
            "DELETE FROM users WHERE id = ? AND role = 'admin'"
        );
        $statement->execute([$id]);
    }
}
