<?php
class Mahasiswa
{
    private $conn;
    private $table_name = "mahasiswa";

    public $id;
    public $nama;
    public $nim;
    public $email;
    public $username;
    public $password;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Periksa apakah Username, Email, atau NIM sudah pernah terdaftar
    public function isExist()
    {
        $query = "SELECT COUNT(*) FROM " . $this->table_name . " 
                  WHERE username = :username OR email = :email OR nim = :nim";
        $stmt = $this->conn->prepare($query);

        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->nim = htmlspecialchars(strip_tags($this->nim));

        $stmt->bindParam(':username', $this->username);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':nim', $this->nim);
        $stmt->execute();

        return $stmt->fetchColumn() > 0;
    }

    // Proses Simpan Data Register ke Tabel Mahasiswa
    public function register()
    {
        $query = "INSERT INTO " . $this->table_name . "
                  SET nama=:nama, nim=:nim, email=:email, username=:username, password=:password";

        $stmt = $this->conn->prepare($query);

        $this->nama = htmlspecialchars(strip_tags($this->nama));
        $this->nim = htmlspecialchars(strip_tags($this->nim));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->username = htmlspecialchars(strip_tags($this->username));

        // Hash password demi keamanan
        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);

        $stmt->bindParam(':nama', $this->nama);
        $stmt->bindParam(':nim', $this->nim);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':username', $this->username);
        $stmt->bindParam(':password', $hashed_password);

        return $stmt->execute();
    }

    // Proses Authenticasi Login
    public function login($username, $password)
    {
        $query = "SELECT id, nama, nim, email, username, password 
                  FROM " . $this->table_name . " 
                  WHERE username = :username";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verifikasi kecocokan password
            if (password_verify($password, $row['password'])) {
                $this->id = $row['id'];
                $this->nama = $row['nama'];
                $this->nim = $row['nim'];
                $this->email = $row['email'];
                $this->username = $row['username'];
                return true;
            }
        }
        return false;
    }
}
?>