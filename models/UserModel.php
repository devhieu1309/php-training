<?php

require_once 'BaseModel.php';

class UserModel extends BaseModel
{

    // public function findUserById($id)
    // {
    //     $sql = 'SELECT * FROM users WHERE id = ' . $id;
    //     $user = $this->select($sql);
    //     return $user;
    // }

    public function findUserById($id)
    {
        $sql = 'SELECT * FROM users WHERE id = ? LIMIT 1';
        $stmt = self::$_connection->prepare($sql);
        if (!$stmt) {
            echo "Prepare failed: ";
            die();
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        return $user ?: null;
    }


    // public function findUser($keyword)
    // {
    //     $sql = 'SELECT * FROM users WHERE user_name LIKE %' . $keyword . '%' . ' OR user_email LIKE %' . $keyword . '%';
    //     $user = $this->select($sql);
    //     return $user;
    // }
    public function findUser($keyword)
    {
        $sql = 'SELECT * FROM users 
            WHERE user_name LIKE ? 
               OR user_email LIKE ?';

        $stmt = self::$_connection->prepare($sql);
        if (!$stmt) {
            echo "Prepare failed: ";
            die();
        }

        $kw = '%' . $keyword . '%';
        $stmt->bind_param('ss', $kw, $kw);
        $stmt->execute();
        $result = $stmt->get_result();
        $users = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $users;
    }


    /**
     * Authentication user
     * @param $userName
     * @param $password
     * @return array
     */
    // public function auth($userName, $password) {
    //     $md5Password = md5($password);
    //     $sql = 'SELECT * FROM users WHERE name = "' . $userName . '" AND password = "'.$md5Password.'"';

    //     $user = $this->select($sql);
    //     return $user;
    // }

    public function auth($userName, $password)
    {
        $md5Password = md5($password);
        $sql = 'SELECT * FROM users WHERE name = ? AND password = ? LIMIT 1';
        $stmt = self::$_connection->prepare($sql);
        if (!$stmt) {
            echo "Prepare failed: ";
            die();
        }

        $stmt->bind_param('ss', $userName, $md5Password);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();
        return $user ?: false;
    }


    /**
     * Delete user by id
     * @param $id
     * @return mixed
     */
    // public function deleteUserById($id)
    // {
    //     $sql = 'DELETE FROM users WHERE id = ' . $id;
    //     return $this->delete($sql);
    // }
    public function deleteUserById($id)
    {
        $sql = 'DELETE FROM users WHERE id = ?';
        $stmt = self::$_connection->prepare($sql);
        if (!$stmt) {
            echo "Prepare failed: ";
            die();
        }

        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }

        $affectedRows = $stmt->affected_rows;
        $stmt->close();

        return $affectedRows;
    }


    /**
     * Update user
     * @param $input
     * @return mixed
     */
    // public function updateUser($input)
    // {
    //     $sql = 'UPDATE users SET 
    //              name = "' . mysqli_real_escape_string(self::$_connection, $input['name']) . '", 
    //              password="' . md5($input['password']) . '"
    //             WHERE id = ' . $input['id'];

    //     $user = $this->update($sql);

    //     return $user;
    // }
    public function updateUser($input)
    {
        $md5Password = md5($input['password']);
        $sql = 'UPDATE users SET name = ?, password = ? WHERE id = ?';
        $stmt = self::$_connection->prepare($sql);
        if (!$stmt) {
            throw new \Exception('Prepare failed: ' . self::$_connection->error);
        }
        $stmt->bind_param('ssi', $input['name'], $md5Password, $input['id']);
        if (!$stmt->execute()) {
            $stmt->close();
            die();
        }

        $affectedRows = $stmt->affected_rows;
        $stmt->close();
        return $affectedRows;
    }


    /**
     * Insert user
     * @param $input
     * @return mixed
     */
    // public function insertUser($input)
    // {
    //     $sql = "INSERT INTO `app_web1`.`users` (`name`, `password`) VALUES (" .
    //         "'" . $input['name'] . "', '" . md5($input['password']) . "')";

    //     $user = $this->insert($sql);

    //     return $user;
    // }

    public function insertUser($input)
    {
        $sql = "INSERT INTO `app_web1`.`users` (`name`, `password`) VALUES (?, ?)";
        $stmt = self::$_connection->prepare($sql);
        if (!$stmt) {
            echo "Prepare failed: ";
            die();
        }
        $hashedPassword = md5($input['password']);
        $stmt->bind_param('ss', $input['name'], $hashedPassword);

        if (!$stmt->execute()) {
            $stmt->close();
            die();
        }

        $insertId = $stmt->insert_id;
        $stmt->close();
        return $insertId; 
    }


    /**
     * Search users
     * @param array $params
     * @return array
     */
    // public function getUsers($params = []) {
    //     //Keyword
    //     if (!empty($params['keyword'])) {
    //         $sql = 'SELECT * FROM users WHERE name LIKE "%' . $params['keyword'] .'%"';
    //         // echo $sql; die();
    //         //Keep this line to use Sql Injection
    //         //Don't change
    //         //Example keyword: abcef%";TRUNCATE banks;##
    //         // $users = self::$_connection->multi_query($sql);

    //         //Get data
    //         $users = $this->query($sql);
    //     } else {
    //         $sql = 'SELECT * FROM users';
    //         $users = $this->select($sql);
    //     }

    //     return $users;
    // }
    public function getUsers($params = [])
    {
        if (!empty($params['keyword'])) {
            $sql = 'SELECT * FROM users WHERE name LIKE ?';
            $stmt = self::$_connection->prepare($sql);
            if (!$stmt) {
                echo "Prepare failed:";
                die();
            }

            $keyword = '%' . $params['keyword'] . '%';
            $stmt->bind_param('s', $keyword);
            $stmt->execute();

            $result = $stmt->get_result();
            $users = $result->fetch_all(MYSQLI_ASSOC);

            $stmt->close();
        } else {
            $sql = 'SELECT * FROM users';
            $res = self::$_connection->query($sql);
            if (!$res) {
                echo "Query failed:";
                die();
            }
            $users = $res->fetch_all(MYSQLI_ASSOC);
            $res->free();
        }

        return $users;
    }
}
