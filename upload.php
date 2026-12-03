<?php
// Persistent database file
$dbFile = 'database.json';

// Safe loader that initializes empty arrays if database.json doesn't exist or is invalid
function getOrInitializeDb($dbFile) {
    if (file_exists($dbFile) && filesize($dbFile) > 0) {
        $content = file_get_contents($dbFile);
        $decoded = json_decode($content, true);
        if (is_array($decoded)) {
            // Updated array_merge with new keys
            return array_merge([
                'psic' => [], 
                'psoc' => [], 
                'psgc' => [],
                'pcoicop' => [],
                'pscc' => []
            ], $decoded);
        }
    }
    
    // Start with empty dataset structures including PCOICOP and PSCC
    $emptyDb = [
        'psic'    => [],
        'psoc'    => [],
        'psgc'    => [],
        'pcoicop' => [],
        'pscc'    => []
    ];
    file_put_contents($dbFile, json_encode($emptyDb, JSON_PRETTY_PRINT));
    return $emptyDb;
}

// ... keep parseCSVContent() function ...

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentDb = getOrInitializeDb($dbFile);
    $type = $_POST['classification_type'] ?? 'psic';
    $msg = "";

    // 1. Local File Upload Handling
    if (isset($_FILES['data_file']) && $_FILES['data_file']['error'] === UPLOAD_ERR_OK) {
        $fileContent = file_get_contents($_FILES['data_file']['tmp_name']);
        $newRecords = parseCSVContent($fileContent, $type);
        if (!empty($newRecords)) {
            // Overwrite ONLY the targeted section with new records
            $currentDb[$type] = $newRecords;
            file_put_contents($dbFile, json_encode($currentDb, JSON_PRETTY_PRINT));
            $msg = "Uploaded " . count($newRecords) . " " . strtoupper($type) . " records from file!";
        } else {
            $msg = "Error: File format invalid or empty.";
        }
    } 
    // 2. Remote Repository Sync Link Handling
    elseif (!empty($_POST['repo_url'])) {
        $url = filter_var($_POST['repo_url'], FILTER_SANITIZE_URL);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'PHP-PSCUP-Sync');
        $fileContent = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($fileContent !== FALSE && $httpCode === 200) {
            $newRecords = parseCSVContent($fileContent, $type);
            if (!empty($newRecords)) {
                $currentDb[$type] = $newRecords;
                file_put_contents($dbFile, json_encode($currentDb, JSON_PRETTY_PRINT));
                $msg = "Synced " . count($newRecords) . " " . strtoupper($type) . " records from repository URL!";
            } else {
                $msg = "Error: Could not parse CSV structure from repository.";
            }
        } else {
            $msg = "Error: Failed to fetch repository file from provided URL (HTTP Code: $httpCode).";
        }
    } else {
        $msg = "Error: Please select a file or enter a repository URL.";
    }

    header("Location: index.php?msg=" . urlencode($msg));
    exit;
}

function parseCSVContent($content, $type) {
    $lines = explode("\n", str_replace("\r", "", $content));
    $records = [];

    // Tracks hierarchy state during line-by-line parsing
    $currentSection = 'A';
    $currentMajorGroup = '1';
    $lastTitleIndex = -1;

    foreach ($lines as $index => $line) {
        if ($index === 0 || empty(trim($line))) continue; // Skip initial empty line or header

        $row = str_getcsv($line);
        if (count($row) < 2) continue;

        // Trim whitespace from all cells
        $row = array_map('trim', $row);

        // -------------------------------------------------------------
        // 1. PSIC PARSER (Multi-column hierarchy: Cols A-E = Code, Col F = Title)
        // -------------------------------------------------------------
        if ($type === 'psic') {
            $code = '';
            $level = '';

            // Sanitize string cells to handle non-breaking spaces or accidental whitespace
            $colA = isset($row[0]) ? trim((string)$row[0]) : '';
            $colB = isset($row[1]) ? trim((string)$row[1]) : '';
            $colC = isset($row[2]) ? trim((string)$row[2]) : '';
            $colD = isset($row[3]) ? trim((string)$row[3]) : '';
            $colE = isset($row[4]) ? trim((string)$row[4]) : '';
            $title = isset($row[5]) ? trim((string)$row[5]) : '';

            if ($colA !== '') { // Column A: Section
                $code = $colA;
                $level = 'Section';
                $currentSection = $code;
            } elseif ($colB !== '') { // Column B: Division
                $code = $colB;
                $level = 'Division';
            } elseif ($colC !== '') { // Column C: Group
                $code = $colC;
                $level = 'Group';
            } elseif ($colD !== '') { // Column D: Class
                $code = $colD;
                $level = 'Class';
            } elseif ($colE !== '') { // Column E: Sub-Class
                $code = $colE;
                $level = 'Sub-Class';
            }

            if ($code !== '' && $title !== '') {
                // Clean special characters and extract keywords
                $cleanTitle = strtolower(preg_replace('/[^\w\s]/u', '', $title));
                $keywords   = array_values(array_filter(explode(' ', $cleanTitle)));

                $records[] = [
                    'code'        => $code,
                    'level'       => $level,
                    'title'       => $title,
                    'description' => "PSIC $level ($code) - " . $title,
                    'section'     => $currentSection ?? null,
                    'keywords'    => $keywords,
                ];
            }
        }

        // -------------------------------------------------------------
        // 2. PSOC PARSER (Cols A-C = Code, Col D = Title/Desc, Col F = ISCO)
        // -------------------------------------------------------------
        elseif ($type === 'psoc') {
            // Official PSOC 2012 Major Group Map
            $psocMajorGroupTitles = [
                '1' => 'Major Group 1 - MANAGERS',
                '2' => 'Major Group 2 - PROFESSIONALS',
                '3' => 'Major Group 3 - TECHNICIANS AND ASSOCIATE PROFESSIONALS',
                '4' => 'Major Group 4 - CLERICAL SUPPORT WORKERS',
                '5' => 'Major Group 5 - SERVICE AND SALES WORKERS',
                '6' => 'Major Group 6 - SKILLED AGRICULTURAL, FORESTRY AND FISHERY WORKERS',
                '7' => 'Major Group 7 - CRAFT AND RELATED TRADES WORKERS',
                '8' => 'Major Group 8 - PLANT AND MACHINE OPERATORS AND ASSEMBLERS',
                '9' => 'Major Group 9 - ELEMENTARY OCCUPATIONS',
                '0' => 'Major Group 0 - ARMED FORCES OCCUPATIONS'
            ];

            $colA = trim((string)($row[0] ?? ''));
            $colB = trim((string)($row[1] ?? ''));
            $colC = trim((string)($row[2] ?? ''));
            $colTitleDesc = trim((string)($row[3] ?? ''));
            $iscoCode = trim((string)($row[5] ?? ''));

            // Detect Major Group Header in Column D (e.g., "Major Group 1" or "Major Group 1 MANAGERS")
            if (empty($colA) && empty($colB) && empty($colC) && !empty($colTitleDesc)) {
                if (preg_match('/Major Group\s+(\d+)/i', $colTitleDesc, $matches)) {
                    $currentMajorGroup = $matches[1];
                } elseif ($lastTitleIndex >= 0 && empty($records[$lastTitleIndex]['description_extended'])) {
                    // Append multiline descriptions/tasks to the previous occupational record
                    $records[$lastTitleIndex]['description'] = $records[$lastTitleIndex]['title'] . " — " . substr($colTitleDesc, 0, 500);
                    $records[$lastTitleIndex]['description_extended'] = true;
                }
                continue;
            }

            // Determine occupational code and level
            $code = '';
            $level = '';

            if (!empty($colC)) {
                $code = $colC;
                $level = 'Unit Group';
            } elseif (!empty($colB)) {
                $code = $colB;
                $level = 'Minor Group';
            } elseif (!empty($colA)) {
                $code = $colA;
                $level = 'Sub-Major Group';
            }

            if (!empty($code) && !empty($colTitleDesc)) {
                $majorGroupDigit = substr(preg_replace('/[^0-9]/', '', $code), 0, 1) ?: ($currentMajorGroup ?? '1');
                $sectionTitle = $psocMajorGroupTitles[$majorGroupDigit] ?? ("Major Group " . $majorGroupDigit);

                $records[] = [
                    'code'              => $code,
                    'majorGroup'        => $majorGroupDigit,
                    'section'           => $majorGroupDigit,
                    'section_title'     => $sectionTitle,
                    'title'             => $colTitleDesc,
                    'level'             => $level,
                    'isco'              => !empty($iscoCode) ? $iscoCode : $code,
                    'description'       => "PSOC $level ($code) - " . $colTitleDesc,
                    'keywords'          => array_values(array_filter(explode(' ', strtolower(preg_replace('/[^\w\s]/u', '', $colTitleDesc))))),
                    'typicalIndustries' => ['General Industry']
                ];
                $lastTitleIndex = count($records) - 1;
            }
        }

        // -------------------------------------------------------------
        // 3. PSGC PARSER (10-Digit PSGC Breakdown)
        // -------------------------------------------------------------
        elseif ($type === 'psgc') {
            $rawCode = trim((string)($row[0] ?? ''));
            $name = trim((string)($row[1] ?? ''));
            $level = trim((string)($row[3] ?? ''));

            // Ensure code is padded to 10 digits
            $code = str_pad($rawCode, 10, '0', STR_PAD_LEFT);

            if (!empty($rawCode) && !empty($name) && strtolower($name) !== 'name') {
                // Extract 10-digit coding components according to PSA Revision 1
                $regionCode   = substr($code, 0, 2);  // First 2 digits
                $provCode     = substr($code, 2, 3);  // Next 3 digits
                $cityMunCode  = substr($code, 5, 2);  // Next 2 digits
                $brgyCode     = substr($code, 7, 3);  // Last 3 digits

                $records[] = [
                    'code'        => $code,
                    'name'        => $name,
                    'level'       => $level ?: 'Bgy',
                    'regionCode'  => $regionCode,
                    'provCode'    => $provCode,
                    'cityMunCode' => $cityMunCode,
                    'brgyCode'    => $brgyCode,
                    'oldCode'     => $row[2] ?? '',
                    'cityClass'   => $row[6] ?? '',
                    'incomeClass' => $row[7] ?? '',
                    'urbanRural'  => $row[8] ?? '',
                    'population'  => $row[9] ?? ''
                ];
            }
        }

        // -------------------------------------------------------------
        // 4. PCOICOP PARSER (Multi-column hierarchy: Cols A-E = Code, Col F = Title/Desc)
        // -------------------------------------------------------------
        elseif ($type === 'pcoicop') {
            $currentDivision = $currentDivision ?? 'Division 01 - FOOD AND NON-ALCOHOLIC BEVERAGES';

            $colGroup    = trim((string)($row[0] ?? '')); // Col A: Group (01.1)
            $colClass    = trim((string)($row[1] ?? '')); // Col B: Class (01.1.1)
            $colSubClass = trim((string)($row[2] ?? '')); // Col C: Sub-Class (01.1.1.1)
            $colItem     = trim((string)($row[3] ?? '')); // Col D: Item (01.1.1.11)
            $colSubItem  = trim((string)($row[4] ?? '')); // Col E: Sub-Item (01.1.1.110)
            $colDesc     = trim((string)($row[5] ?? '')); // Col F: Description / Title
            $colCoicop18 = trim((string)($row[6] ?? '')); // Col G: 2018 UN COICOP
            $colCpc      = trim((string)($row[7] ?? '')); // Col H: 2009 CPC 2.1

            // 1. Detect Division Headers or Explanatory Bullet Rows in Column F
            if (empty($colGroup) && empty($colClass) && empty($colSubClass) && empty($colItem) && empty($colSubItem)) {
                if (!empty($colDesc)) {
                    if (preg_match('/^Division\s+(\d+)\.?(.*)/i', $colDesc, $matches)) {
                        $divCode = sprintf("%02d", (int)$matches[1]);
                        $divTitle = trim($matches[2]);
                        $currentDivision = "Division $divCode - " . ($divTitle ?: "General Category");
                    } elseif ($lastTitleIndex >= 0) {
                        // Append bullet items/inclusion notes to keywords AND description of the parent item
                        $cleanNote = preg_replace('/^[\s\-\:\.\*]+/', '', $colDesc);
                        if (!empty($cleanNote)) {
                            // Expand parent keywords so items like "wheat", "rice", "corn" are searchable!
                            $extraWords = array_values(array_filter(explode(' ', strtolower(preg_replace('/[^\w\s]/u', '', $cleanNote)))));
                            $records[$lastTitleIndex]['keywords'] = array_values(array_unique(array_merge($records[$lastTitleIndex]['keywords'], $extraWords)));
                            
                            if (strlen($records[$lastTitleIndex]['description']) < 1200) {
                                $records[$lastTitleIndex]['description'] .= " | Includes: " . $cleanNote;
                            }
                        }
                    }
                }
                continue;
            }

            // 2. Determine Code and Hierarchical Level
            $code  = '';
            $level = '';

            if (!empty($colSubItem)) {
                $code  = $colSubItem;
                $level = 'Sub-Item';
            } elseif (!empty($colItem)) {
                $code  = $colItem;
                $level = 'Item';
            } elseif (!empty($colSubClass)) {
                $code  = $colSubClass;
                $level = 'Sub-Class';
            } elseif (!empty($colClass)) {
                $code  = $colClass;
                $level = 'Class';
            } elseif (!empty($colGroup)) {
                $code  = $colGroup;
                $level = 'Group';
            }

            // Clean title/description
            $cleanTitle = preg_replace('/^[\s\-\:\.\*]+/', '', $colDesc);
            $cleanTitle = trim(rtrim($cleanTitle, ':'));

            if (!empty($code) && !empty($cleanTitle)) {
                $divPrefix = substr(preg_replace('/[^0-9]/', '', $code), 0, 2);
                $titleWords = array_values(array_filter(explode(' ', strtolower(preg_replace('/[^\w\s]/u', '', $cleanTitle)))));

                // Inside upload.php (PCOICOP block)
            $records[] = [
                'code'          => (string)$code,
                'level'         => (string)$level,
                'section'       => (string)$divPrefix,
                'section_title' => (string)$currentDivision,
                'title'         => (string)$cleanTitle,
                'description'   => "PCOICOP " . $level . " (" . $code . ") - " . $cleanTitle,
                'keywords'      => $titleWords
            ];
                $lastTitleIndex = count($records) - 1;
            }
        }

        // -------------------------------------------------------------
        // 5. PSCC PARSER (Custom Hierarchical Parser for 2022 PSCC Structure)
        // -------------------------------------------------------------
        elseif ($type === 'pscc') {
            $colHeading    = trim($row[0] ?? ''); // Col A: Heading
            $colPscc2022   = trim($row[1] ?? ''); // Col B: 2022 PSCC
            $colDesc       = trim($row[2] ?? ''); // Col C: DESCRIPTION
            $colUnit       = trim($row[3] ?? ''); // Col D: Unit of Quantity
            $colPscc2019   = trim($row[4] ?? ''); // Col E: 2019 PSCC
            $colAhtn2022   = trim($row[5] ?? ''); // Col F: AHTN 2022

            // Skip table headers or empty rows
            if (empty($colDesc) || strtolower($colDesc) === 'description') continue;

            // Track Section / Chapter Headers (e.g., "SECTION I...", "Chapter 1...")
            if (preg_match('/^SECTION\s+([I|V|X]+)/i', $colDesc)) {
                $currentSection = $colDesc;
                continue;
            }
            if (preg_match('/^Chapter\s+\d+/i', $colDesc)) {
                $currentChapter = $colDesc;
                continue;
            }

            // Determine Code and Classification Level
            $code  = '';
            $level = '';

            if (!empty($colPscc2022)) {
                $code  = $colPscc2022;
                $level = 'Sub-Heading / Commodity';
            } elseif (!empty($colHeading)) {
                $code  = $colHeading;
                $level = 'Heading';
            }

            // Clean up description prefix dashes (e.g., "- - - Male cattle :" -> "Male cattle")
            $cleanTitle = preg_replace('/^[\s\-\:]+/', '', $colDesc);
            $cleanTitle = trim(rtrim($cleanTitle, ':'));

            if (!empty($code) && !empty($cleanTitle)) {
                $records[] = [
                    'code'          => $code,
                    'title'         => $cleanTitle,
                    'rawDescription'=> $colDesc,
                    'level'         => $level,
                    'unit'          => $colUnit,
                    'pscc2019'      => $colPscc2019,
                    'ahtn2022'      => $colAhtn2022,
                    'description'   => "PSCC $level ($code) - " . $cleanTitle . ($colUnit ? " [Unit: $colUnit]" : ""),
                    'keywords'      => array_values(array_filter(explode(' ', strtolower($cleanTitle))))
                ];
            }
        }
    }

    return $records;
}