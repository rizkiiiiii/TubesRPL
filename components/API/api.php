<?php
// api.php - Versi lengkap & lebih solid
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once "config.php"; // pastikan menghasilkan $conn (mysqli)

// --- util ---
$method   = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;

function getJsonInput()
{
    $d = file_get_contents("php://input");
    return $d ? json_decode($d, true) : [];
}
function send($data, $code = 200)
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// alias mapping: biar frontend yang pakai nama lain tetep aman
$aliases = [
    'pembelian'      => 'data_pembayaran',
    'data_pembelian' => 'data_pembayaran',
    'pembayaran'     => 'data_pembayaran',
    'payments'       => 'data_pembayaran',
    'pesanan'        => 'create_order', // jika ada yang panggil 'pesanan' untuk create
    'pemesanan'      => 'create_order',
    'orders'         => 'create_order',
    'transaksi'      => 'data_pembayaran',
];

if ($resource !== null && isset($aliases[$resource])) {
    $resource = $aliases[$resource];
}

// jika tidak ada resource, tampilkan daftar resource yang tersedia
if (! $resource) {
    send([
        "status"              => "ok",
        "message"             => "API aktif. Gunakan parameter ?resource=",
        "available_resources" => [
            "role", "pegawai", "pelanggan", "meja", "bahan_baku", "menu",
            "order_items", "create_order", "data_pembayaran", "report", "laporan_keuangan",
        ],
    ]);
}

// safe wrapper untuk query->fetch_all pada mysqli
function fetch_all_safe($conn, $sql)
{
    $res = $conn->query($sql);
    if ($res === false) {
        return [];
    }

    return $res->fetch_all(MYSQLI_ASSOC);
}

// --- router ---
switch ($resource) {

    /* ================= ROLE ================= */
    case 'role':
        if ($method === 'GET') {
            if (isset($_GET['id'])) {
                $id   = (int) $_GET['id'];
                $stmt = $conn->prepare("SELECT * FROM role WHERE id_role=?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                send($stmt->get_result()->fetch_assoc());
            }
            send(fetch_all_safe($conn, "SELECT * FROM role"));
        } elseif ($method === 'POST') {
            $in   = getJsonInput();
            $nama = $in['nama_role'] ?? null;
            $des  = $in['deskripsi'] ?? null;
            if (! $nama) {
                send(["error" => "nama_role required"], 400);
            }

            $stmt = $conn->prepare("INSERT INTO role (nama_role, deskripsi) VALUES (?,?)");
            $stmt->bind_param("ss", $nama, $des);
            if ($stmt->execute()) {
                send(["id" => $stmt->insert_id], 201);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'PUT') {
            $in   = getJsonInput();
            $id   = (int) ($in['id_role'] ?? 0);
            $nama = $in['nama_role'] ?? null;
            $des  = $in['deskripsi'] ?? null;
            if (! $id || ! $nama) {
                send(["error" => "id_role & nama_role required"], 400);
            }

            $stmt = $conn->prepare("UPDATE role SET nama_role=?, deskripsi=? WHERE id_role=?");
            $stmt->bind_param("ssi", $nama, $des, $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'DELETE') {
            $in = getJsonInput();
            $id = (int) ($in['id_role'] ?? $_GET['id'] ?? 0);
            if (! $id) {
                send(["error" => "id_role required"], 400);
            }

            $stmt = $conn->prepare("DELETE FROM role WHERE id_role=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        }
        break;

    /* ================= PEGAWAI ================= */
    case 'pegawai':
        if ($method === 'GET') {
            if (isset($_GET['id'])) {
                $id   = (int) $_GET['id'];
                $stmt = $conn->prepare("SELECT * FROM pegawai WHERE id_pegawai=?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                send($stmt->get_result()->fetch_assoc());
            }
            send(fetch_all_safe($conn, "SELECT * FROM pegawai"));
        } elseif ($method === 'POST') {
            $in      = getJsonInput();
            $nama    = $in['nama_pegawai'] ?? null;
            $email   = $in['email'] ?? null;
            $telepon = $in['telepon'] ?? null;
            $alamat  = $in['alamat'] ?? null;
            $gaji    = (float) ($in['gaji'] ?? 0);
            $id_role = isset($in['id_role']) ? (int) $in['id_role'] : null;
            if (! $nama) {
                send(["error" => "nama_pegawai required"], 400);
            }

            // nama,email,telepon,alamat,gaji,id_role
            $stmt = $conn->prepare("INSERT INTO pegawai (nama_pegawai,email,telepon,alamat,gaji,id_role) VALUES (?,?,?,?,?,?)");
            // s s s s d i
            $stmt->bind_param("ssssdi", $nama, $email, $telepon, $alamat, $gaji, $id_role);
            if ($stmt->execute()) {
                send(["id" => $stmt->insert_id], 201);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'PUT') {
            $in = getJsonInput();
            $id = (int) ($in['id_pegawai'] ?? 0);
            if (! $id) {
                send(["error" => "id_pegawai required"], 400);
            }

            $nama    = $in['nama_pegawai'] ?? null;
            $email   = $in['email'] ?? null;
            $telepon = $in['telepon'] ?? null;
            $alamat  = $in['alamat'] ?? null;
            $gaji    = (float) ($in['gaji'] ?? 0);
            $id_role = isset($in['id_role']) ? (int) $in['id_role'] : null;
            $stmt    = $conn->prepare("UPDATE pegawai SET nama_pegawai=?, email=?, telepon=?, alamat=?, gaji=?, id_role=? WHERE id_pegawai=?");
            $stmt->bind_param("ssssdii", $nama, $email, $telepon, $alamat, $gaji, $id_role, $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'DELETE') {
            $in = getJsonInput();
            $id = (int) ($in['id_pegawai'] ?? $_GET['id'] ?? 0);
            if (! $id) {
                send(["error" => "id_pegawai required"], 400);
            }

            $stmt = $conn->prepare("DELETE FROM pegawai WHERE id_pegawai=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        }
        break;

    /* ================= PELANGGAN ================= */
    case 'pelanggan':
        if ($method === 'GET') {
            if (isset($_GET['id'])) {
                $id   = (int) $_GET['id'];
                $stmt = $conn->prepare("SELECT * FROM pelanggan WHERE id_pelanggan=?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                send($stmt->get_result()->fetch_assoc());
            }
            send(fetch_all_safe($conn, "SELECT * FROM pelanggan"));
        } elseif ($method === 'POST') {
            $in     = getJsonInput();
            $nama   = $in['nama_pelanggan'] ?? null;
            $jumlah = (int) ($in['jumlah_orang'] ?? 1);
            $waktu  = $in['waktu_kedatangan'] ?? null;
            if (! $nama) {
                send(["error" => "nama_pelanggan required"], 400);
            }

            $stmt = $conn->prepare("INSERT INTO pelanggan (nama_pelanggan,jumlah_orang,waktu_kedatangan) VALUES (?,?,?)");
            $stmt->bind_param("sis", $nama, $jumlah, $waktu);
            if ($stmt->execute()) {
                send(["id" => $stmt->insert_id], 201);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'PUT') {
            $in = getJsonInput();
            $id = (int) ($in['id_pelanggan'] ?? 0);
            if (! $id) {
                send(["error" => "id_pelanggan required"], 400);
            }

            $nama   = $in['nama_pelanggan'] ?? null;
            $jumlah = (int) ($in['jumlah_orang'] ?? 1);
            $waktu  = $in['waktu_kedatangan'] ?? null;
            $stmt   = $conn->prepare("UPDATE pelanggan SET nama_pelanggan=?, jumlah_orang=?, waktu_kedatangan=? WHERE id_pelanggan=?");
            $stmt->bind_param("sisi", $nama, $jumlah, $waktu, $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'DELETE') {
            $in = getJsonInput();
            $id = (int) ($in['id_pelanggan'] ?? $_GET['id'] ?? 0);
            if (! $id) {
                send(["error" => "id_pelanggan required"], 400);
            }

            $stmt = $conn->prepare("DELETE FROM pelanggan WHERE id_pelanggan=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        }
        break;

    /* ================= MEJA ================= */
    case 'meja':
        if ($method === 'GET') {
            if (isset($_GET['no_meja'])) {
                $no   = $_GET['no_meja'];
                $stmt = $conn->prepare("SELECT * FROM meja WHERE no_meja=?");
                $stmt->bind_param("s", $no);
                $stmt->execute();
                send($stmt->get_result()->fetch_assoc());
            }
            send(fetch_all_safe($conn, "SELECT * FROM meja"));
        } elseif ($method === 'POST') {
            $in     = getJsonInput();
            $no     = $in['no_meja'] ?? null;
            $status = $in['status_meja'] ?? 'tersedia';
            $kap    = (int) ($in['kapasitas'] ?? 4);
            if (! $no) {
                send(["error" => "no_meja required"], 400);
            }

            $stmt = $conn->prepare("INSERT INTO meja (no_meja,status_meja,kapasitas) VALUES (?,?,?)");
            $stmt->bind_param("ssi", $no, $status, $kap);
            if ($stmt->execute()) {
                send(["no_meja" => $no], 201);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'PUT') {
            $in = getJsonInput();
            $no = $in['no_meja'] ?? null;
            if (! $no) {
                send(["error" => "no_meja required"], 400);
            }

            $status = $in['status_meja'] ?? 'tersedia';
            $kap    = (int) ($in['kapasitas'] ?? 4);
            $stmt   = $conn->prepare("UPDATE meja SET status_meja=?, kapasitas=? WHERE no_meja=?");
            $stmt->bind_param("sis", $status, $kap, $no);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'DELETE') {
            $no = $_GET['no_meja'] ?? getJsonInput()['no_meja'] ?? null;
            if (! $no) {
                send(["error" => "no_meja required"], 400);
            }

            $stmt = $conn->prepare("DELETE FROM meja WHERE no_meja=?");
            $stmt->bind_param("s", $no);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        }
        break;

    /* ================= BAHAN_BAKU ================= */
    case 'bahan_baku':
        if ($method === 'GET') {
            if (isset($_GET['id'])) {
                $id   = (int) $_GET['id'];
                $stmt = $conn->prepare("SELECT * FROM bahan_baku WHERE id_bahan=?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                send($stmt->get_result()->fetch_assoc());
            }
            send(fetch_all_safe($conn, "SELECT * FROM bahan_baku"));
        } elseif ($method === 'POST') {
            $in     = getJsonInput();
            $nama   = $in['nama_bahan'] ?? null;
            $stok   = (float) ($in['stok'] ?? 0);
            $satuan = $in['satuan'] ?? 'pcs';
            $harga  = (float) ($in['harga_satuan'] ?? 0);
            if (! $nama) {
                send(["error" => "nama_bahan required"], 400);
            }

            $stmt = $conn->prepare("INSERT INTO bahan_baku (nama_bahan,stok,satuan,harga_satuan) VALUES (?,?,?,?)");
            $stmt->bind_param("sdsd", $nama, $stok, $satuan, $harga);
            if ($stmt->execute()) {
                send(["id" => $stmt->insert_id], 201);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'PUT') {
            $in = getJsonInput();
            $id = (int) ($in['id_bahan'] ?? 0);
            if (! $id) {
                send(["error" => "id_bahan required"], 400);
            }

            $nama   = $in['nama_bahan'] ?? null;
            $stok   = (float) ($in['stok'] ?? 0);
            $satuan = $in['satuan'] ?? 'pcs';
            $harga  = (float) ($in['harga_satuan'] ?? 0);
            $stmt   = $conn->prepare("UPDATE bahan_baku SET nama_bahan=?, stok=?, satuan=?, harga_satuan=? WHERE id_bahan=?");
            $stmt->bind_param("sdsdi", $nama, $stok, $satuan, $harga, $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'DELETE') {
            $id = (int) ($_GET['id'] ?? getJsonInput()['id_bahan'] ?? 0);
            if (! $id) {
                send(["error" => "id_bahan required"], 400);
            }

            $stmt = $conn->prepare("DELETE FROM bahan_baku WHERE id_bahan=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        }
        break;

    /* ================= MENU ================= */
    case 'menu':
        if ($method === 'GET') {
            if (isset($_GET['id'])) {
                $id   = (int) $_GET['id'];
                $stmt = $conn->prepare("SELECT * FROM menu WHERE id_menu=?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                send($stmt->get_result()->fetch_assoc());
            }
            send(fetch_all_safe($conn, "SELECT * FROM menu"));
        } elseif ($method === 'POST') {
            $in       = getJsonInput();
            $nama     = $in['nama_menu'] ?? null;
            $kategori = $in['kategori'] ?? null;
            $harga    = (float) ($in['harga'] ?? 0);
            $status   = $in['status'] ?? 'tersedia';
            $des      = $in['deskripsi'] ?? null;
            if (! $nama) {
                send(["error" => "nama_menu required"], 400);
            }

            $stmt = $conn->prepare("INSERT INTO menu (nama_menu,kategori,harga,status,deskripsi) VALUES (?,?,?,?,?)");
            $stmt->bind_param("ssdss", $nama, $kategori, $harga, $status, $des);
            if ($stmt->execute()) {
                send(["id" => $stmt->insert_id], 201);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'PUT') {
            $in = getJsonInput();
            $id = (int) ($in['id_menu'] ?? 0);
            if (! $id) {
                send(["error" => "id_menu required"], 400);
            }

            $nama     = $in['nama_menu'] ?? null;
            $kategori = $in['kategori'] ?? null;
            $harga    = (float) ($in['harga'] ?? 0);
            $status   = $in['status'] ?? 'tersedia';
            $des      = $in['deskripsi'] ?? null;
            $stmt     = $conn->prepare("UPDATE menu SET nama_menu=?, kategori=?, harga=?, status=?, deskripsi=? WHERE id_menu=?");
            $stmt->bind_param("ssdssi", $nama, $kategori, $harga, $status, $des, $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'DELETE') {
            $id = (int) ($_GET['id'] ?? getJsonInput()['id_menu'] ?? 0);
            if (! $id) {
                send(["error" => "id_menu required"], 400);
            }

            $stmt = $conn->prepare("DELETE FROM menu WHERE id_menu=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        }
        break;

    /* ================= ORDER_ITEMS ================= */
    case 'order_items':
        if ($method === 'GET') {
            send(fetch_all_safe($conn, "SELECT oi.*, m.nama_menu FROM order_items oi LEFT JOIN menu m ON m.id_menu=oi.id_menu"));
        } elseif ($method === 'POST') {
            $in         = getJsonInput();
            $id_pesanan = (int) ($in['id_pesanan'] ?? 0);
            $id_menu    = (int) ($in['id_menu'] ?? 0);
            $qty        = (int) ($in['qty'] ?? 1);
            $harga      = (float) ($in['harga_satuan'] ?? 0);
            if (! $id_pesanan || ! $id_menu) {
                send(["error" => "id_pesanan & id_menu required"], 400);
            }

            $stmt = $conn->prepare("INSERT INTO order_items (id_pesanan,id_menu,qty,harga_satuan) VALUES (?,?,?,?)");
            $stmt->bind_param("iiid", $id_pesanan, $id_menu, $qty, $harga);
            if ($stmt->execute()) {
                send(["id" => $stmt->insert_id], 201);
            }

            send(["error" => $stmt->error], 500);
        } elseif ($method === 'DELETE') {
            $id = (int) ($_GET['id'] ?? getJsonInput()['id_item'] ?? 0);
            if (! $id) {
                send(["error" => "id_item required"], 400);
            }

            $stmt = $conn->prepare("DELETE FROM order_items WHERE id_item=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                send(["status" => "ok"]);
            }

            send(["error" => $stmt->error], 500);
        }
        break;

    /* ================= PESANAN / CREATE ORDER ================= */
    case 'create_order':
        if ($method !== 'POST') {
            send(["error" => "Use POST for create_order"], 405);
        }

        $in           = getJsonInput();
        $id_pelanggan = isset($in['id_pelanggan']) ? (int) $in['id_pelanggan'] : null;
        $no_meja      = $in['no_meja'] ?? null;
        $catatan      = $in['catatan'] ?? null;
        $items        = $in['items'] ?? [];
        if (! is_array($items) || empty($items)) {
            send(["error" => "items array required"], 400);
        }

        $conn->begin_transaction();
        try {
            $jumlah = 0;
            foreach ($items as $it) {$jumlah += intval($it['qty'] ?? 1);}

            // id_pelanggan (can be null), no_meja (string), catatan (string), jumlah_pesanan (int)
            $stmt = $conn->prepare("INSERT INTO pesanan (id_pelanggan,no_meja,catatan,jumlah_pesanan,status_pesanan) VALUES (?,?,?,?, 'baru')");
            // use types: i s s i => "issi" (id_pelanggan may be null -> pass null as NULLable param; mysqli requires passing null as null)
            // To avoid type issues when id_pelanggan is null, cast to null or 0 and allow DB default/fk handling
            $id_pelanggan_param = $id_pelanggan !== null ? $id_pelanggan : 0;
            $stmt->bind_param("issi", $id_pelanggan_param, $no_meja, $catatan, $jumlah);
            $stmt->execute();
            $id_pesanan = $stmt->insert_id;

            $stmtItem = $conn->prepare("INSERT INTO order_items (id_pesanan,id_menu,qty,harga_satuan) VALUES (?,?,?,?)");
            foreach ($items as $it) {
                $idm = (int) $it['id_menu'];
                $q   = (int) ($it['qty'] ?? 1);
                $h   = (float) ($it['harga_satuan'] ?? 0);
                $stmtItem->bind_param("iiid", $id_pesanan, $idm, $q, $h);
                $stmtItem->execute();
            }
            $conn->commit();
            send(["id_pesanan" => $id_pesanan], 201);
        } catch (Exception $e) {
            $conn->rollback();
            send(["error" => "Transaction failed: " . $e->getMessage()], 500);
        }
        break;

    /* ================= DATA_PEMBAYARAN ================= */
    case 'data_pembayaran':
        if ($method === 'GET') {
            send(fetch_all_safe($conn, "SELECT * FROM data_pembayaran"));
        } elseif ($method === 'POST') {
            $in           = getJsonInput();
            $id_pesanan   = isset($in['id_pesanan']) ? (int) $in['id_pesanan'] : null;
            $id_pelanggan = isset($in['id_pelanggan']) ? (int) $in['id_pelanggan'] : null;
            $metode       = $in['metode_pembayaran'] ?? null;
            $total        = (float) ($in['total_harga'] ?? 0);
            $status       = $in['status_pembayaran'] ?? 'pending';
            $id_pegawai   = isset($in['id_pegawai']) ? (int) $in['id_pegawai'] : null;
            $catatan      = $in['catatan'] ?? null;

            $stmt = $conn->prepare("INSERT INTO data_pembayaran (id_pesanan,id_pelanggan,metode_pembayaran,total_harga,status_pembayaran,id_pegawai,catatan) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param("iisdsis", $id_pesanan, $id_pelanggan, $metode, $total, $status, $id_pegawai, $catatan);
            if ($stmt->execute()) {
                if ($status === 'lunas' && $id_pesanan) {
                    $u = $conn->prepare("UPDATE pesanan SET status_pesanan='selesai' WHERE id_pesanan=?");
                    $u->bind_param("i", $id_pesanan);
                    $u->execute();
                }
                send(["id_pembayaran" => $stmt->insert_id], 201);
            }
            send(["error" => $stmt->error], 500);
        } else {
            send(["error" => "Method not allowed"], 405);
        }
        break;

    /* ================= LAPORAN KEUANGAN / REPORT ================= */
    case 'laporan_keuangan':
    case 'report':
        if ($method === 'GET') {
            $start = $_GET['period_start'] ?? null;
            $end   = $_GET['period_end'] ?? null;
            if ($start && $end) {
                $stmt = $conn->prepare("SELECT SUM(total_harga) as total_pendapatan FROM data_pembayaran WHERE DATE(tanggal_pembayaran) BETWEEN ? AND ?");
                $stmt->bind_param("ss", $start, $end);
                $stmt->execute();
                $res = $stmt->get_result()->fetch_assoc();
                send(["total_pendapatan" => $res['total_pendapatan'] ?? 0]);
            }
            send(fetch_all_safe($conn, "SELECT * FROM laporan_keuangan"));
        } elseif ($method === 'POST') {
            $in     = getJsonInput();
            $start  = $in['period_start'] ?? null;
            $end    = $in['period_end'] ?? null;
            $dibuat = $in['dibuat_oleh'] ?? null;
            if (! $start || ! $end) {
                send(["error" => "period_start & period_end required"], 400);
            }

            $stmt = $conn->prepare("SELECT SUM(total_harga) as total FROM data_pembayaran WHERE DATE(tanggal_pembayaran) BETWEEN ? AND ?");
            $stmt->bind_param("ss", $start, $end);
            $stmt->execute();
            $total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
            $ins   = $conn->prepare("INSERT INTO laporan_keuangan (periode_start,periode_end,total_pendapatan,dibuat_oleh) VALUES (?,?,?,?)");
            $ins->bind_param("ssds", $start, $end, $total, $dibuat);
            if ($ins->execute()) {
                send(["id" => $ins->insert_id, "total_pendapatan" => $total], 201);
            }

            send(["error" => $ins->error], 500);
        } else {
            send(["error" => "Method not allowed"], 405);
        }
        break;

    /* ================= DEFAULT - unknown resource (tidak langsung 400) ================= */
    default:
        // jangan kirim 400 agar frontend gak error "Failed to load resource: 400"
        send([
            "status"    => "unknown_resource",
            "message"   => "Resource '$resource' tidak dikenali. Periksa parameter ?resource= pada request.",
            "available" => [
                "role", "pegawai", "pelanggan", "meja", "bahan_baku", "menu",
                "order_items", "create_order", "data_pembayaran", "report", "laporan_keuangan",
            ],
        ], 200);
        break;
}
