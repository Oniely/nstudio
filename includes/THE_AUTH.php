<?php

require_once 'THE_MYSQL.php';

class Auth
{
    public $db;

    public function __construct(Mysql $db)
    {
        $this->db = $db;
    }

    public function getUser($user_id)
    {
        $data = $this->db->selectWhere('site_user', 'id', '=', $user_id, 'int');
        return $data[0];
    }

    public function hash_password($password)
    {
        $options = [
            'cost' => 12
        ];
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, $options);

        return $hashedPassword;
    }

    const MAX_LOGIN_FAILURES = 5;
    const LOCKOUT_MINUTES = 15;

    public static function clientIp()
    {
        // Render's proxy appends the real client address last
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($forwarded !== '') {
            $parts = array_map('trim', explode(',', $forwarded));
            return substr(end($parts), 0, 45);
        }
        return substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
    }

    public function isLoginLocked($identifier, $ip)
    {
        $rows = $this->db->select(
            "SELECT COUNT(*) AS failures FROM login_attempts WHERE identifier = ? AND ip = ? AND attempted_at > NOW() - INTERVAL " . self::LOCKOUT_MINUTES . " MINUTE",
            [strtolower($identifier), $ip]
        );
        return $rows && (int) $rows[0]['failures'] >= self::MAX_LOGIN_FAILURES;
    }

    public function recordLoginFailure($identifier, $ip)
    {
        try {
            $this->db->insert("INSERT INTO login_attempts (identifier, ip) VALUES (?, ?)", [strtolower($identifier), $ip]);
        } catch (PDOException $e) {
            error_log('Login attempt not recorded: ' . $e->getMessage());
        }
    }

    public function clearLoginFailures($identifier, $ip)
    {
        try {
            $this->db->delete("DELETE FROM login_attempts WHERE identifier = ? AND ip = ?", [strtolower($identifier), $ip]);
        } catch (PDOException $e) {
            error_log('Login attempts not cleared: ' . $e->getMessage());
        }
    }

    public function loginAuth($userNameEmail, $password)
    {
        $column = filter_var($userNameEmail, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $sqlQuery = "SELECT * FROM site_user WHERE $column = ?";

        $result = $this->db->select($sqlQuery, [$userNameEmail]);

        if (is_array($result) && sizeof($result) > 0) {
            $row = $result[0];

            // Login stays case-sensitive like the old BINARY comparison.
            if ($row[$column] === $userNameEmail && password_verify($password, $row["password"])) {
                session_regenerate_id(true);
                $_SESSION['id'] = $row['id'];
                return true;
            } else {
                unset($_SESSION["id"]);
                return false;
            }
        } else {
            unset($_SESSION["id"]);
            return false;
        }
    }

    public function signUpAuth($fname, $lname, $contact, $username, $email, $password)
    {
        $sqlQuery = "SELECT * FROM site_user WHERE username=? OR email=?";

        $result = $this->db->select($sqlQuery, [$username, $email]);

        if ($result && sizeof($result) > 0) {
            return false;
        }

        $hashedPass = $this->hash_password($password);

        $sqlQuery = "INSERT INTO site_user (fname, lname, contact_number, username, email, password) VALUES (?, ?, ?, ?, ?, ?)";
        $queryStatus = $this->db->insert($sqlQuery, [$fname, $lname, $contact, $username, $email, $hashedPass]);

        if ($queryStatus) {
            return true;
        } else {
            return false;
        }
    }

    public function updateProfile($fname, $lname, $contact, $username, $email, $password = "", $profile_img = "profile_img")
    {

        try {
            if (isset($_SESSION['id'])) {
                if ($password != "") {
                    $hashedPass = $this->hash_password($password);
                }

                $sqlQuery = "UPDATE site_user SET fname=?, lname=?, contact_number=?";
                $params = [$fname, $lname, $contact];

                $queryStatus = $this->checkUsernameAndEmail($_SESSION['id'], $username, $email);
                if (!$queryStatus) {
                    $sqlQuery .= ", username=?, email=? ";
                    // maybe check username and email again if doesn't exists or implement it to the checkUsernameAndEmail method
                    $params[] = $username;
                    $params[] = $email;
                }
                if ($queryStatus === "ALREADY EXIST") {
                    return "Account already exist.";
                }

                if (isset($hashedPass)) {
                    $sqlQuery .= ", password=? ";
                    $params[] = $hashedPass;
                }

                $img_path = $this->getImageFromInput($profile_img);
                if ($img_path) {
                    $sqlQuery .= ", image_path=? ";
                    $params[] = $img_path;
                }

                $sqlQuery .= " WHERE id = ?";
                $params[] = $_SESSION['id'];

                return $this->db->update($sqlQuery, $params) ? "Profile updated" : "Something went wrong.";
            } else {
                return false;
            }
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function checkUsernameAndEmail($userId, $username, $email)
    {
        $user = $this->getUser($userId);

        if ($user['username'] === $username && $user['email'] === $email) {
            return true;
        } else {
            $sql = "SELECT * FROM site_user WHERE (username = ? OR email = ?) AND username != ? AND email != ?";
            $res =  $this->db->select($sql, [$username, $email, $user['username'], $user['email']]);

            if ($res) {
                return "ALREADY EXIST";
            } else {
                return false;
            }
        }
    }

    public function getImageFromInput($inputName)
    {
        if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['size'] <= 0 || $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        $file_temp = $_FILES[$inputName]['tmp_name'];
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file_temp);

        if ($_FILES[$inputName]['size'] > 2 * 1024 * 1024 || !isset($allowedTypes[$mimeType]) || @getimagesize($file_temp) === false) {
            return false;
        }

        $file_name = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
        $destination = 'img/profile/' . $file_name;

        if (move_uploaded_file($file_temp, __DIR__ . '/../img/profile/' . $file_name)) {
            return $destination;
        }

        return false;
    }
}
