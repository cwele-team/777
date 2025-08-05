<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Połączenie z bazą
require_once 'db.php';

// Logowanie do pliku
function log_debug($msg) {
    file_put_contents('debug.log', $msg . PHP_EOL, FILE_APPEND);
}

// ====== GET - POBIERANIE KATEGORII ======
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $categories = [];
    try {
        $sql = "SELECT string_techniczna FROM Kategorie_problemow";
        $result = $conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row['string_techniczna'];
            }
            echo json_encode($categories);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Błąd podczas pobierania kategorii: ' . $conn->error]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Wystąpił wyjątek: ' . $e->getMessage()]);
    } finally {
        $conn->close();
    }
    exit;
}

// ====== POST - PRZESYŁANIE ZGŁOSZENIA ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Logowanie danych POST
    log_debug("=== NOWE ZGŁOSZENIE ===");
    log_debug(print_r($_POST, true));

    $categoryName = $_POST['category'] ?? '';
    $email = $_POST['email'] ?? '';
    $description = $_POST['description'] ?? '';

    // Walidacja
    if (empty($categoryName) || empty($email) || empty($description)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Wszystkie pola są wymagane.'
        ]);
        exit;
    }

    try {
        // Sprawdzenie czy kategoria istnieje
        $stmt = $conn->prepare("SELECT id FROM Kategorie_problemow WHERE string_techniczna = ?");
        if (!$stmt) {
            throw new Exception("Błąd przygotowania SELECT: " . $conn->error);
        }

        $stmt->bind_param("s", $categoryName);
        $stmt->execute();
        $result = $stmt->get_result();
        $categoryRow = $result->fetch_assoc();
        $stmt->close();

        if (!$categoryRow) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Wybrana kategoria nie istnieje.'
            ]);
            exit;
        }

        $categoryId = $categoryRow['id'];
        log_debug("ID kategorii: $categoryId");

        // Wstawienie zgłoszenia
        // Zapytanie bez user_id i data_zgloszenia
        $stmt = $conn->prepare("INSERT INTO Zgloszenia (kat_problemu, email, opis) VALUES (?, ?, ?)");
        if (!$stmt) {
            throw new Exception("Błąd przygotowania INSERT: " . $conn->error);
        }

        // Typy parametrów dla bind_param: iss (int, string, string)
        $stmt->bind_param("iss", $categoryId, $email, $description);
        $executed = $stmt->execute();
        $stmt->close();

        if ($executed) {
            echo json_encode([
                'success' => true,
                'message' => 'Zgłoszenie zostało wysłane pomyślnie.'
            ]);
            log_debug("Zgłoszenie zapisane OK.");
        } else {
            throw new Exception("Błąd wykonania INSERT: " . $conn->error);
        }

    } catch (Exception $e) {
        http_response_code(500);
        log_debug("BŁĄD: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Błąd serwera: ' . $e->getMessage()
        ]);
    } finally {
        $conn->close();
        log_debug("=== KONIEC ZGŁOSZENIA ===\n");
    }
    exit;
}

// ====== METODA NIEOBSŁUGIWANA ======
http_response_code(405);
echo json_encode(['error' => 'Metoda niedozwolona.']);
