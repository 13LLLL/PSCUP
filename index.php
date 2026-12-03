<?php
$dbFile = 'database.json';

require_once 'upload.php';

// Ensure the database file is initialized properly
if (!file_exists($dbFile) || filesize($dbFile) === 0) {
    getOrInitializeDb($dbFile);
}

$dbContent = file_get_contents($dbFile);
$data = json_decode($dbContent, true) ?: ['psic' => [], 'psoc' => [], 'psgc' => [], 'pcoicop' => [], 'pscc' => []];
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PSCUP - Philippine Statistical Classifications Unified Portal</title>
    <link rel="icon" type="image/svg+xml" href="https://upload.wikimedia.org/wikipedia/commons/2/25/Philippine_Statistics_Authority.svg">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- MiniSearch Library for Fast Keyword & Stem Search -->
    <script src="https://cdn.jsdelivr.net/npm/minisearch@7.1.0/dist/umd/index.min.js"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        gov: {
                            navy: '#0F2942',
                            blue: '#1E40AF',
                            light: '#2563EB',
                            gold: '#D4AF37',
                            goldHover: '#B59223',
                            accent: '#0284C7'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .glass-header { background: rgba(15, 41, 66, 0.95); backdrop-filter: blur(8px); }
        .hero-pattern {
            background-color: #0F2942;
            background-image: radial-gradient(#1E40AF 0.75px, transparent 0.75px), radial-gradient(#1E40AF 0.75px, #0F2942 0.75px);
            background-size: 30px 30px;
            background-position: 0 0, 15px 15px;
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-800 bg-slate-50 min-h-screen flex flex-col">

    <!-- Primary Header Navbar -->
    <header class="glass-header text-white sticky top-0 z-40 border-b border-slate-700/50 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <!-- Brand Logo -->
            <div class="flex items-center space-x-3 cursor-pointer" onclick="switchTab('unified')">
                <img src="https://upload.wikimedia.org/wikipedia/commons/2/25/Philippine_Statistics_Authority.svg" 
                    alt="Philippine Statistics Authority Logo" 
                    class="h-10 w-auto drop-shadow-sm transition-transform hover:scale-105">
                <div>
                    <div class="flex items-center space-x-2">
                        <span class="font-black text-lg tracking-wider text-white">PSCUP</span>
                        <span class="bg-gov-gold text-slate-950 font-bold text-[10px] px-1.5 py-0.5 rounded tracking-widest uppercase">Unified</span>
                    </div>
                    <p class="text-[11px] text-slate-300 font-light hidden sm:block">Philippine Statistical Classifications Unified Portal</p>
                </div>
            </div>

            <!-- View Navigation Tabs -->
            <nav class="hidden md:flex items-center space-x-1 bg-slate-800/80 p-1 rounded-xl border border-slate-700/60">
                <button onclick="switchTab('unified')" id="nav-unified" class="nav-btn active px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all duration-150 flex items-center space-x-2 text-white bg-gov-blue shadow">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>Cross Search</span>
                </button>
                <button onclick="switchTab('psic')" id="nav-psic" class="nav-btn px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all duration-150 flex items-center space-x-2 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    <i class="fa-solid fa-industry text-purple-400"></i>
                    <span>PSIC (Industry)</span>
                </button>
                <button onclick="switchTab('psoc')" id="nav-psoc" class="nav-btn px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all duration-150 flex items-center space-x-2 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    <i class="fa-solid fa-user-gear text-emerald-400"></i>
                    <span>PSOC (Occupation)</span>
                </button>
                <button onclick="switchTab('pcoicop')" id="nav-pcoicop" class="nav-btn px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all duration-150 flex items-center space-x-2 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    <i class="fa-solid fa-cart-shopping text-cyan-400"></i>
                    <span>PCOICOP (Consumption)</span>
                </button>
                <button onclick="switchTab('pscc')" id="nav-pscc" class="nav-btn px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all duration-150 flex items-center space-x-2 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    <i class="fa-solid fa-boxes-packing text-rose-400"></i>
                    <span>PSCC (Commodity)</span>
                </button>
                <button onclick="switchTab('psgc')" id="nav-psgc" class="nav-btn px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all duration-150 flex items-center space-x-2 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    <i class="fa-solid fa-map-location-dot text-amber-400"></i>
                    <span>PSGC (Geographic)</span>
                </button>
            </nav>

            <!-- Repository Sync -->
            <div class="flex items-center space-x-3">
                <button onclick="toggleSyncModal()" class="px-3 py-1.5 bg-gov-gold/20 hover:bg-gov-gold text-gov-gold hover:text-slate-950 border border-gov-gold/40 rounded-lg text-xs font-bold transition flex items-center space-x-1.5">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <span>Sync Database</span>
                </button>
            </div>
        </div>
    </header>

    <?php if (isset($_GET['msg'])): ?>
        <div class="max-w-7xl mx-auto px-4 mt-4 w-full">
            <div class="p-3 bg-emerald-500/10 border border-emerald-500/30 rounded-xl text-xs text-emerald-700 font-medium flex items-center justify-between">
                <span><i class="fa-solid fa-circle-check mr-2"></i><?php echo htmlspecialchars($_GET['msg']); ?></span>
                <a href="index.php" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></a>
            </div>
        </div>
    <?php endif; ?>

    <main class="flex-grow flex flex-col">

        <!-- VIEW 1: UNIFIED CROSS-SEARCH LANDING PAGE -->
        <div id="view-unified" class="view-section flex-grow flex flex-col">
            <!-- Hero Search Header -->
            <section class="hero-pattern text-white py-12 px-4 sm:px-6 lg:px-8 border-b border-slate-800">
                <div class="max-w-5xl mx-auto text-center space-y-6">
                    <h1 class="text-2xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                        Cross-Search <span class="text-transparent bg-clip-text bg-gradient-to-r from-gov-gold via-amber-200 to-white">Industries & Occupations</span>
                    </h1>
                    <p class="text-sm sm:text-base text-slate-300 max-w-2xl mx-auto font-light">
                        Search any keyword to simultaneously retrieve matching PSIC (Industry) and PSOC (Occupation) classifications.
                    </p>

                    <!-- Central Search Input -->
                    <div class="max-w-3xl mx-auto relative mt-4">
                        <div class="relative flex items-center">
                            <i class="fa-solid fa-magnifying-glass absolute left-5 text-slate-400 text-lg"></i>
                            <input 
                                type="text" 
                                id="unifiedSearchInput" 
                                placeholder="Type job title, industry, or term (e.g., Software, Fish, Nurse, Driver, Mining)..."
                                class="w-full pl-14 pr-28 py-4 bg-white/95 backdrop-blur text-slate-900 placeholder-slate-400 font-medium rounded-2xl shadow-2xl outline-none focus:ring-4 focus:ring-gov-gold/50 text-sm sm:text-base border border-white"
                            >
                            <button id="unifiedClearBtn" onclick="document.getElementById('unifiedSearchInput').value=''; renderUnifiedResults();" class="absolute right-4 text-slate-400 hover:text-slate-600 hidden text-sm bg-slate-100 hover:bg-slate-200 p-1.5 rounded-lg transition">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <!-- Suggested Search Tags -->
                        <div class="flex flex-wrap items-center justify-center gap-2 mt-4 text-xs">
                            <span class="text-slate-400 font-medium mr-1">Popular Terms:</span>
                            <button onclick="applyUnifiedTag('Fish')" class="px-2.5 py-1 rounded-lg bg-slate-800/80 hover:bg-gov-gold hover:text-slate-950 border border-slate-700 text-slate-300 transition">Fisheries & Fish</button>
                            <button onclick="applyUnifiedTag('Mining')" class="px-2.5 py-1 rounded-lg bg-slate-800/80 hover:bg-gov-gold hover:text-slate-950 border border-slate-700 text-slate-300 transition">Mining & Ores</button>
                            <button onclick="applyUnifiedTag('Software')" class="px-2.5 py-1 rounded-lg bg-slate-800/80 hover:bg-gov-gold hover:text-slate-950 border border-slate-700 text-slate-300 transition">Software & IT</button>
                            <button onclick="applyUnifiedTag('Driver')" class="px-2.5 py-1 rounded-lg bg-slate-800/80 hover:bg-gov-gold hover:text-slate-950 border border-slate-700 text-slate-300 transition">Driver / Transport</button>
                            <button onclick="applyUnifiedTag('Nurse')" class="px-2.5 py-1 rounded-lg bg-slate-800/80 hover:bg-gov-gold hover:text-slate-950 border border-slate-700 text-slate-300 transition">Nursing</button>
                        </div>
                    </div>
                </div>
            </section>
            <br />

            <!-- Side-By-Side Cross Search Results -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12 w-full flex-grow">
                <div class="flex items-center justify-between mb-4 border-b border-slate-200 pb-3">
                    <h2 class="text-lg font-bold text-slate-900">Cross-Classification Results</h2>
                    <div class="flex items-center space-x-3">
                        <div class="flex items-center space-x-1 text-xs text-slate-500">
                            <label for="unifiedLimit">Show:</label>
                            <select id="unifiedLimit" onchange="renderUnifiedResults()" class="bg-white border border-slate-300 rounded px-2 py-1 font-semibold text-slate-700 outline-none">
                                <option value="10" selected>10</option>
                                <option value="20">20</option>
                                <option value="30">30</option>
                                <option value="40">40</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                        <span id="psicMatchBadge" class="text-xs bg-purple-100 text-purple-700 font-semibold px-2.5 py-1 rounded-md">PSIC: 0</span>
                        <span id="psocMatchBadge" class="text-xs bg-emerald-100 text-emerald-700 font-semibold px-2.5 py-1 rounded-md">PSOC: 0</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                    <!-- LEFT COLUMN: PSIC -->
                    <div class="space-y-4">
                        <div class="flex items-center justify-between bg-purple-50 border border-purple-200/80 p-3 rounded-xl">
                            <div class="flex items-center space-x-2 text-purple-900">
                                <i class="fa-solid fa-industry text-purple-600"></i>
                                <span class="font-bold text-xs uppercase tracking-wider">PSIC Matches (Industry / Business)</span>
                            </div>
                            <button onclick="switchTab('psic')" class="text-xs font-semibold text-purple-700 hover:underline">View in PSIC Tool &rarr;</button>
                        </div>
                        <div id="unifiedPsicContainer" class="space-y-3"></div>
                    </div>

                    <!-- RIGHT COLUMN: PSOC -->
                    <div class="space-y-4">
                        <div class="flex items-center justify-between bg-emerald-50 border border-emerald-200/80 p-3 rounded-xl">
                            <div class="flex items-center space-x-2 text-emerald-900">
                                <i class="fa-solid fa-user-gear text-emerald-600"></i>
                                <span class="font-bold text-xs uppercase tracking-wider">PSOC Matches (Job Titles / Occupations)</span>
                            </div>
                            <button onclick="switchTab('psoc')" class="text-xs font-semibold text-emerald-700 hover:underline">View in PSOC Tool &rarr;</button>
                        </div>
                        <div id="unifiedPsocContainer" class="space-y-3"></div>
                    </div>
                </div>
            </section>

            <!-- Directory Cards (Under Results, hidden automatically when search is active) -->
            <section id="directoryCardsSection" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12 w-full">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-slate-900">Explore All Classification Directories</h2>
                    <p class="text-xs text-slate-500 mt-1">Directly browse or search within individual classification systems.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    
                    <!-- PSIC Card (Purple) -->
                    <div onclick="switchTab('psic')" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-md hover:shadow-xl hover:border-purple-300 transition cursor-pointer group flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="p-2.5 rounded-xl bg-purple-50 text-purple-600 border border-purple-100 group-hover:bg-purple-600 group-hover:text-white transition">
                                    <i class="fa-solid fa-industry text-lg"></i>
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-purple-700 bg-purple-100 px-2 py-0.5 rounded-full">PSIC</span>
                            </div>
                            <h3 class="font-bold text-slate-900 text-base group-hover:text-purple-600 transition">Industrial Classification</h3>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">Browse all 21 Sections (A-U) of economic activities, manufacturing, trade, and industry codes.</p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-purple-600">
                            <span>Open PSIC</span><i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition"></i>
                        </div>
                    </div>

                    <!-- PSOC Card (Emerald) -->
                    <div onclick="switchTab('psoc')" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-md hover:shadow-xl hover:border-emerald-300 transition cursor-pointer group flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="p-2.5 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 group-hover:bg-emerald-600 group-hover:text-white transition">
                                    <i class="fa-solid fa-user-gear text-lg"></i>
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full">PSOC</span>
                            </div>
                            <h3 class="font-bold text-slate-900 text-base group-hover:text-emerald-600 transition">Occupational Classification</h3>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">Browse Major Groups (1-9), job titles, skill levels (1-4), and ISCO-08 occupational mappings.</p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-emerald-600">
                            <span>Open PSOC</span><i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition"></i>
                        </div>
                    </div>

                    <!-- PCOICOP Card (Cyan/Teal) -->
                    <div onclick="switchTab('pcoicop')" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-md hover:shadow-xl hover:border-cyan-300 transition cursor-pointer group flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="p-2.5 rounded-xl bg-cyan-50 text-cyan-600 border border-cyan-100 group-hover:bg-cyan-600 group-hover:text-white transition">
                                    <i class="fa-solid fa-cart-shopping text-lg"></i>
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-cyan-700 bg-cyan-100 px-2 py-0.5 rounded-full">PCOICOP</span>
                            </div>
                            <h3 class="font-bold text-slate-900 text-base group-hover:text-cyan-600 transition">Individual Consumption</h3>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">Classification of individual consumption expenditures according to purpose and services.</p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-cyan-600">
                            <span>Open PCOICOP</span><i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition"></i>
                        </div>
                    </div>

                    <!-- PSCC Card (Pink/Rose) -->
                    <div onclick="switchTab('pscc')" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-md hover:shadow-xl hover:border-pink-300 transition cursor-pointer group flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="p-2.5 rounded-xl bg-pink-50 text-pink-600 border border-pink-100 group-hover:bg-pink-600 group-hover:text-white transition">
                                    <i class="fa-solid fa-boxes-packing text-lg"></i>
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-pink-700 bg-pink-100 px-2 py-0.5 rounded-full">PSCC</span>
                            </div>
                            <h3 class="font-bold text-slate-900 text-base group-hover:text-pink-600 transition">Commodity Classification</h3>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">Standard coding system for traded goods, products, import/export, and commodities.</p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-pink-600">
                            <span>Open PSCC</span><i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition"></i>
                        </div>
                    </div>

                    <!-- PSGC Card (Amber) -->
                    <div onclick="switchTab('psgc')" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-md hover:shadow-xl hover:border-amber-300 transition cursor-pointer group flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="p-2.5 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 group-hover:bg-amber-600 group-hover:text-white transition">
                                    <i class="fa-solid fa-map-location-dot text-lg"></i>
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full">PSGC</span>
                            </div>
                            <h3 class="font-bold text-slate-900 text-base group-hover:text-amber-600 transition">Geographic Codes</h3>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">Lookup 10-digit PSGC codes for Regions, Provinces, Cities, Municipalities, and Barangays.</p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-amber-600">
                            <span>Open PSGC Explorer</span><i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition"></i>
                        </div>
                    </div>

                </div>
            </section>
        </div>

        <!-- VIEW 2: PSIC TOOL -->
        <div id="view-psic" class="view-section hidden max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center space-x-2">
                        <span class="p-2 rounded-lg bg-purple-100 text-purple-700"><i class="fa-solid fa-industry"></i></span>
                        <h2 class="text-xl font-bold text-slate-900">Philippine Standard Industrial Classification (PSIC)</h2>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Detailed breakdown of economic activities, industry divisions, groups, classes, and sub-classes.</p>
                </div>
            </div>
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm flex items-center flex-grow">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 ml-2 mr-3"></i>
                        <input type="text" id="psicToolSearch" placeholder="Type keyword to search PSIC codes, descriptions, or titles..." class="w-full bg-transparent text-sm outline-none">
                    </div>
                    <div class="flex items-center space-x-1 text-xs text-slate-500 bg-white p-3 rounded-xl border border-slate-200 shadow-sm whitespace-nowrap">
                        <label for="psicLimit">Show:</label>
                        <select id="psicLimit" onchange="renderPsicTool()" class="bg-white border border-slate-300 rounded px-2 py-1 font-semibold text-slate-700 outline-none">
                            <option value="10" selected>10</option>
                            <option value="20">20</option>
                            <option value="30">30</option>
                            <option value="40">40</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                </div>
                <div id="psicToolContainer" class="space-y-3"></div>
                <!-- PSIC Pagination -->
                <div id="psicPagination" class="flex items-center justify-between pt-4 border-t border-slate-200"></div>
            </div>
        </div>

        <!-- VIEW 3: PSOC TOOL -->
        <div id="view-psoc" class="view-section hidden max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center space-x-2">
                        <span class="p-2 rounded-lg bg-emerald-100 text-emerald-700"><i class="fa-solid fa-user-gear"></i></span>
                        <h2 class="text-xl font-bold text-slate-900">Philippine Standard Occupational Classification (PSOC)</h2>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Classification of job titles, duties, skill levels (1-4), and ISCO-08 occupational crosswalks.</p>
                </div>
            </div>
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm flex items-center flex-grow">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 ml-2 mr-3"></i>
                        <input type="text" id="psocToolSearch" placeholder="Type keyword to search job titles, or ISCO codes..." class="w-full bg-transparent text-sm outline-none">
                    </div>
                    <div class="flex items-center space-x-1 text-xs text-slate-500 bg-white p-3 rounded-xl border border-slate-200 shadow-sm whitespace-nowrap">
                        <label for="psocLimit">Show:</label>
                        <select id="psocLimit" onchange="renderPsocTool()" class="bg-white border border-slate-300 rounded px-2 py-1 font-semibold text-slate-700 outline-none">
                            <option value="10" selected>10</option>
                            <option value="20">20</option>
                            <option value="30">30</option>
                            <option value="40">40</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                </div>
                <div id="psocToolContainer" class="space-y-3"></div>
                <!-- PSOC Pagination -->
                <div id="psocPagination" class="flex items-center justify-between pt-4 border-t border-slate-200"></div>
            </div>
        </div>

        <!-- VIEW 4: PSGC TOOL (MATCHED CONTAINER LAYOUT) -->
        <div id="view-psgc" class="view-section hidden max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <!-- Tool Header -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center space-x-2">
                        <span class="p-2 rounded-lg bg-amber-100 text-amber-700"><i class="fa-solid fa-map-location-dot"></i></span>
                        <h2 class="text-xl font-bold text-slate-900">Philippine Standard Geographic Code (PSGC)</h2>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Lookup 10-digit administrative codes for Regions, Provinces, Cities, Municipalities, and Barangays.</p>
                </div>
            </div>

            <!-- Cascading Location Filter Dropdowns -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center space-x-1.5">
                        <i class="fa-solid fa-filter text-amber-500"></i>
                        <span>Filter by Location Hierarchy</span>
                    </span>
                    <button onclick="resetPsgcFilters()" class="text-xs font-semibold text-amber-600 hover:text-amber-800 transition">
                        Reset Dropdowns
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <!-- Region Dropdown -->
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Region</label>
                        <select id="psgcRegionSelect" onchange="onPsgcRegionChange()" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="">All Regions</option>
                        </select>
                    </div>
                    <!-- Province Dropdown -->
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Province</label>
                        <select id="psgcProvinceSelect" onchange="onPsgcProvinceChange()" disabled class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:outline-none disabled:opacity-50">
                            <option value="">All Provinces</option>
                        </select>
                    </div>
                    <!-- Municipality/City Dropdown -->
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">City / Municipality</label>
                        <select id="psgcCitySelect" onchange="onPsgcCityChange()" disabled class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:outline-none disabled:opacity-50">
                            <option value="">All Cities/Municipalities</option>
                        </select>
                    </div>
                    <!-- Barangay Dropdown -->
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase text-slate-400 mb-1">Barangay</label>
                        <select id="psgcBarangaySelect" onchange="renderPsgcTool()" disabled class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:outline-none disabled:opacity-50">
                            <option value="">All Barangays</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Search Box & Per-Page Controls -->
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm flex items-center flex-grow">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 ml-2 mr-3"></i>
                        <input type="text" id="psgcToolSearch" placeholder="Type location name or 10-digit PSGC code..." class="w-full bg-transparent text-sm outline-none">
                    </div>
                    <div class="flex items-center space-x-1 text-xs text-slate-500 bg-white p-3 rounded-xl border border-slate-200 shadow-sm whitespace-nowrap">
                        <label for="psgcLimit">Show:</label>
                        <select id="psgcLimit" onchange="renderPsgcTool()" class="bg-white border border-slate-300 rounded px-2 py-1 font-semibold text-slate-700 outline-none">
                            <option value="10" selected>10</option>
                            <option value="20">20</option>
                            <option value="30">30</option>
                            <option value="40">40</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                </div>
                <!-- PSGC Tool Cards Container -->
                <div id="psgcToolContainer" class="space-y-3"></div>
                <!-- PSGC Pagination -->
                <div id="psgcPagination" class="flex items-center justify-between pt-4 border-t border-slate-200"></div>
            </div>
        </div>

        <!-- VIEW 5: PCOICOP TOOL -->
        <div id="view-pcoicop" class="view-section hidden max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center space-x-2">
                        <span class="p-2 rounded-lg bg-cyan-100 text-cyan-700"><i class="fa-solid fa-cart-shopping"></i></span>
                        <h2 class="text-xl font-bold text-slate-900">Philippine Classification of Individual Consumption According to Purpose (PCOICOP)</h2>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Classification for individual consumption expenditures by household purpose.</p>
                </div>
            </div>
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm flex items-center flex-grow">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 ml-2 mr-3"></i>
                        <input type="text" id="pcoicopToolSearch" placeholder="Search PCOICOP codes or consumption descriptions..." class="w-full bg-transparent text-sm outline-none">
                    </div>
                    <div class="flex items-center space-x-1 text-xs text-slate-500 bg-white p-3 rounded-xl border border-slate-200 shadow-sm whitespace-nowrap">
                        <label for="pcoicopLimit">Show:</label>
                        <select id="pcoicopLimit" onchange="renderPcoicopTool()" class="bg-white border border-slate-300 rounded px-2 py-1 font-semibold text-slate-700 outline-none">
                            <option value="10" selected>10</option>
                            <option value="20">20</option>
                            <option value="30">30</option>
                            <option value="40">40</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                </div>
                <div id="pcoicopToolContainer" class="space-y-3"></div>
                <!-- PCOICOP Pagination -->
                <div id="pcoicopPagination" class="flex items-center justify-between pt-4 border-t border-slate-200"></div>
            </div>
        </div>

        <!-- VIEW 6: PSCC TOOL -->
        <div id="view-pscc" class="view-section hidden max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center space-x-2">
                        <span class="p-2 rounded-lg bg-rose-100 text-rose-700"><i class="fa-solid fa-boxes-packing"></i></span>
                        <h2 class="text-xl font-bold text-slate-900">Philippine Standard Commodity Classification (PSCC)</h2>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Classification for commodities, imported, and exported goods.</p>
                </div>
            </div>
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm flex items-center flex-grow">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 ml-2 mr-3"></i>
                        <input type="text" id="psccToolSearch" placeholder="Search PSCC codes, commodities, or descriptions..." class="w-full bg-transparent text-sm outline-none">
                    </div>
                    <div class="flex items-center space-x-1 text-xs text-slate-500 bg-white p-3 rounded-xl border border-slate-200 shadow-sm whitespace-nowrap">
                        <label for="psccLimit">Show:</label>
                        <select id="psccLimit" onchange="renderPsccTool()" class="bg-white border border-slate-300 rounded px-2 py-1 font-semibold text-slate-700 outline-none">
                            <option value="10" selected>10</option>
                            <option value="20">20</option>
                            <option value="30">30</option>
                            <option value="40">40</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                </div>
                <div id="psccToolContainer" class="space-y-3"></div>
                <!-- PSCC Pagination -->
                <div id="psccPagination" class="flex items-center justify-between pt-4 border-t border-slate-200"></div>
            </div>
        </div>

    </main>

    <!-- DATABASE UPDATE & REPOSITORY SYNC MODAL -->
    <div id="syncModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-lg w-full overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-cloud-arrow-up text-gov-gold"></i>
                    <h3 class="font-bold text-slate-900 text-sm">Standalone Repository & Excel Sync</h3>
                </div>
                <button onclick="toggleSyncModal()" class="text-slate-400 hover:text-slate-600 p-2"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="upload.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
                <div>
                    <label class="font-bold text-slate-700 block mb-1">Target Classification</label>
                    <select name="classification_type" class="w-full bg-slate-50 border p-2.5 rounded-lg text-slate-800 outline-none">
                        <option value="psic">PSIC (Industrial Classification)</option>
                        <option value="psoc">PSOC (Occupational Classification)</option>
                        <option value="pcoicop">PCOICOP (Individual Consumption)</option>
                        <option value="pscc">PSCC (Commodity Classification)</option>
                        <option value="psgc">PSGC (Geographic Codes)</option>
                    </select>
                </div>
                <div class="border-t pt-3">
                    <label class="font-bold text-slate-700 block mb-1">Option 1: Upload Excel/CSV File</label>
                    <input type="file" name="data_file" accept=".csv, .xlsx, .xls" class="w-full text-slate-500">
                </div>
                <div class="border-t pt-3">
                    <label class="font-bold text-slate-700 block mb-1">Option 2: Sync from GitHub / Repository Link</label>
                    <input type="text" name="repo_url" placeholder="https://raw.githubusercontent.com/user/repo/main/psic_master.csv" class="w-full bg-slate-50 border p-2.5 rounded-lg outline-none">
                </div>
                <div class="pt-4 border-t flex justify-end space-x-2">
                    <button type="button" onclick="toggleSyncModal()" class="px-4 py-2 bg-slate-100 text-slate-700 font-semibold rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-gov-blue text-white font-semibold rounded-lg shadow hover:bg-blue-700">Update Database</button>
                </div>
            </form>
        </div>
    </div>

    <!-- DETAILS MODAL FOR ALL CLASSIFICATIONS -->
    <div id="detailsModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-xl w-full shadow-2xl overflow-hidden border border-slate-100 flex flex-col max-h-[90vh]">
            
            <!-- Modal Header -->
            <div class="p-6 pb-4 border-b border-slate-100 flex items-start justify-between">
                <div>
                    <div class="flex items-center space-x-2 mb-2">
                        <span id="modalBadge" class="font-mono text-xs font-bold px-2.5 py-1 rounded-full"></span>
                        <span id="modalType" class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">CLASSIFICATION DETAILS</span>
                    </div>
                    <!-- Industry Title / Job Title -->
                    <h3 id="modalTitle" class="text-xl font-bold text-slate-900 leading-snug"></h3>
                </div>
                <button onclick="closeDetailsModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-full hover:bg-slate-100 transition">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 space-y-4 overflow-y-auto">
                
                <!-- Section Title Box -->
                <div id="modalSectionBox" class="bg-slate-50 rounded-2xl p-4 border border-slate-200/60">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">SECTION & LEVEL</span>
                    <p id="modalSectionTitle" class="text-sm font-semibold text-slate-800"></p>
                </div>

                <!-- Full Description & Details -->
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">DESCRIPTION & DETAILS</span>
                    <div id="modalDescription" class="bg-slate-50 border border-slate-200/60 rounded-2xl p-4 text-xs sm:text-sm text-slate-600 leading-relaxed min-h-[80px] whitespace-pre-line">
                    </div>
                </div>

                <!-- Extra Fields -->
                <div id="modalExtraFields" class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs pt-2"></div>
            </div>

            <!-- Modal Footer -->
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                <button id="modalCopyBtn" onclick="" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl transition flex items-center space-x-2">
                    <i class="fa-regular fa-copy"></i>
                    <span>Copy Code</span>
                </button>
                <button onclick="closeDetailsModal()" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition">
                    Close
                </button>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gov-navy text-slate-400 border-t border-slate-800 py-6 text-xs text-center">
        <div class="max-w-7xl mx-auto px-4">
            <p>&copy; 2026 Philippine Statistical Classifications Unified System. Standalone Offline System & Repository Sync Enabled. <br> Philippine Statistics Authority Regional Statistical Services Office I</p>
        </div>
    </footer>

    <script>
        const dbData = <?php echo $dbContent; ?>;
        
        const prepareData = (list) => (list || []).map((item, index) => ({
            id: `idx_${index}`,
            ...item
        }));

        const psicData = prepareData(dbData.psic);
        const psocData = prepareData(dbData.psoc);
        const psgcData = prepareData(dbData.psgc);
        const pcoicopData = prepareData(dbData.pcoicop);
        const psccData = prepareData(dbData.pscc);

        // Page State
        const pageState = {
            psic: 1,
            psoc: 1,
            pcoicop: 1,
            pscc: 1,
            psgc: 1
        };

        // O(1) Fast Maps for Geographic Code Hierarchy Lookup
        const regionMap = new Map();
        const provinceMap = new Map();
        const cityMap = new Map();

        // Index PSGC data according to standard 10-digit (RR PPP MM BBB) & 9-digit (RR PP MM BBB) specifications
        psgcData.forEach(item => {
            const rawCode = String(item.code || '').trim();
            const level = (item.level || '').toLowerCase();

            if (level === 'reg' || level === 'region') {
                const regKey = rawCode.substring(0, 2);
                regionMap.set(regKey, item.name);
            } else if (level === 'prov' || level === 'province') {
                // Support both 10-digit (5-char key) and 9-digit (4-char key)
                const provKey = rawCode.length >= 10 ? rawCode.substring(0, 5) : rawCode.substring(0, 4);
                provinceMap.set(provKey, item.name);
            } else if (level === 'mun' || level === 'city' || level === 'submun' || level === 'city/municipality') {
                const cityKey = rawCode.length >= 10 ? rawCode.substring(0, 7) : rawCode.substring(0, 6);
                cityMap.set(cityKey, item.name);
            }
        });

        // Fast Geographic Hierarchy Resolver
        function getPsgcHierarchy(item) {
            if (!item) return { region: 'Unknown Region', province: '', municipality: '' };

            const rawCode = String(item.code || '').trim();
            const isTenDigit = rawCode.length >= 10;

            const regKey = rawCode.substring(0, 2);
            const provKey = isTenDigit ? rawCode.substring(0, 5) : rawCode.substring(0, 4);
            const cityKey = isTenDigit ? rawCode.substring(0, 7) : rawCode.substring(0, 6);

            let regName = item.region || item.region_name || regionMap.get(regKey) || 'Unassigned Region';

            // Explicitly resolve Region 13 code to NCR vs Caraga (Region XIII)
            if (regKey === '13' && !regName.toLowerCase().includes('caraga')) {
                regName = 'National Capital Region (NCR)';
            }

            return {
                region: regName,
                province: item.province || item.province_name || provinceMap.get(provKey) || '',
                municipality: item.municipality || item.city || item.municipality_name || item.city_name || cityMap.get(cityKey) || ''
            };
        }

        function isNcrRegion(regionName, rawCode = '') {
            const codeStr = String(rawCode).trim();
            // Check code prefix 13 (NCR) vs 16 (Caraga in 10-digit PSGC)
            if (codeStr.startsWith('13')) {
                const r = (regionName || '').toLowerCase();
                if (!r.includes('caraga')) return true;
            }
            if (!regionName) return false;
            const r = regionName.toLowerCase();
            return (r.includes('ncr') || r.includes('national capital region')) && !r.includes('caraga');
        }

        function initPsgcDropdowns() {
            const regSelect = document.getElementById('psgcRegionSelect');
            if (!regSelect) return;

            // Collect unique regions directly from PSGC region entities or map
            const regions = [...new Set([
                ...Array.from(regionMap.values()),
                ...psgcData.map(i => getPsgcHierarchy(i).region)
            ])].filter(Boolean).sort((a, b) => a.localeCompare(b));

            regSelect.innerHTML = `<option value="">All Regions</option>` + 
                regions.map(r => `<option value="${r}">${r}</option>`).join('');
        }

        function onPsgcRegionChange() {
            const selectedRegion = document.getElementById('psgcRegionSelect')?.value || '';
            const provSelect = document.getElementById('psgcProvinceSelect');
            const citySelect = document.getElementById('psgcCitySelect');
            const bgySelect = document.getElementById('psgcBarangaySelect');

            pageState.psgc = 1;

            if (!selectedRegion) {
                if (provSelect) { provSelect.innerHTML = `<option value="">All Provinces</option>`; provSelect.disabled = true; }
                if (citySelect) { citySelect.innerHTML = `<option value="">All Cities/Municipalities</option>`; citySelect.disabled = true; }
                if (bgySelect) { bgySelect.innerHTML = `<option value="">All Barangays</option>`; bgySelect.disabled = true; }
                renderPsgcTool();
                return;
            }

            // STRATEGY 2: Direct Bypass for NCR
            if (isNcrRegion(selectedRegion)) {
                if (provSelect) {
                    provSelect.innerHTML = `<option value="NCR_NO_PROV">NCR (No Province)</option>`;
                    provSelect.disabled = true;
                }

                // Strictly fetch Cities/Municipalities/Sub-Municipalities that start with '13' (NCR)
                const ncrCities = [...new Set(
                    psgcData
                        .filter(i => {
                            const code = String(i.code || '').trim();
                            const lvl = (i.level || '').toLowerCase();
                            const isLguLevel = lvl === 'city' || lvl === 'mun' || lvl === 'submun' || lvl === 'city/municipality';
                            
                            // Must be code prefix '13' AND LGU/City level
                            return code.startsWith('13') && isLguLevel;
                        })
                        .map(i => i.name)
                )].filter(Boolean).sort((a, b) => a.localeCompare(b));

                if (citySelect) {
                    citySelect.innerHTML = `<option value="">All Cities/Municipalities</option>` + 
                        ncrCities.map(c => `<option value="${c}">${c}</option>`).join('');
                    citySelect.disabled = false;
                }

                if (bgySelect) { bgySelect.innerHTML = `<option value="">All Barangays</option>`; bgySelect.disabled = true; }

                renderPsgcTool();
                return;
            }

            // Standard Flow for Regular Regions
            const filteredProvinces = [...new Set(
                psgcData
                    .filter(i => getPsgcHierarchy(i).region === selectedRegion)
                    .map(i => getPsgcHierarchy(i).province)
            )].filter(Boolean).sort((a, b) => a.localeCompare(b));

            if (provSelect) {
                provSelect.innerHTML = `<option value="">All Provinces</option>` + 
                    filteredProvinces.map(p => `<option value="${p}">${p}</option>`).join('');
                provSelect.disabled = false;
            }

            if (citySelect) { citySelect.innerHTML = `<option value="">All Cities/Municipalities</option>`; citySelect.disabled = true; }
            if (bgySelect) { bgySelect.innerHTML = `<option value="">All Barangays</option>`; bgySelect.disabled = true; }

            renderPsgcTool();
        }

        function onPsgcProvinceChange() {
            const selectedRegion = document.getElementById('psgcRegionSelect')?.value || '';
            const selectedProvince = document.getElementById('psgcProvinceSelect')?.value || '';
            const citySelect = document.getElementById('psgcCitySelect');
            const bgySelect = document.getElementById('psgcBarangaySelect');

            pageState.psgc = 1;

            if (!selectedProvince) {
                if (citySelect) { citySelect.innerHTML = `<option value="">All Cities/Municipalities</option>`; citySelect.disabled = true; }
                if (bgySelect) { bgySelect.innerHTML = `<option value="">All Barangays</option>`; bgySelect.disabled = true; }
                renderPsgcTool();
                return;
            }

            const filteredCities = [...new Set(
                psgcData
                    .filter(i => {
                        const h = getPsgcHierarchy(i);
                        return (!selectedRegion || h.region === selectedRegion) && h.province === selectedProvince;
                    })
                    .map(i => getPsgcHierarchy(i).municipality)
            )].filter(Boolean).sort((a, b) => a.localeCompare(b));

            if (citySelect) {
                citySelect.innerHTML = `<option value="">All Cities/Municipalities</option>` + 
                    filteredCities.map(c => `<option value="${c}">${c}</option>`).join('');
                citySelect.disabled = false;
            }

            if (bgySelect) { bgySelect.innerHTML = `<option value="">All Barangays</option>`; bgySelect.disabled = true; }

            renderPsgcTool();
        }

        function onPsgcCityChange() {
            const selectedRegion = document.getElementById('psgcRegionSelect')?.value || '';
            const selectedProvince = document.getElementById('psgcProvinceSelect')?.value || '';
            const selectedCity = document.getElementById('psgcCitySelect')?.value || '';
            const bgySelect = document.getElementById('psgcBarangaySelect');

            pageState.psgc = 1;

            if (!selectedCity) {
                if (bgySelect) { bgySelect.innerHTML = `<option value="">All Barangays</option>`; bgySelect.disabled = true; }
                renderPsgcTool();
                return;
            }

            const isNcr = isNcrRegion(selectedRegion);

            const filteredBarangays = [...new Set(
                psgcData
                    .filter(i => {
                        const h = getPsgcHierarchy(i);
                        const lvl = (i.level || '').toLowerCase();
                        
                        const regionMatch = !selectedRegion || h.region === selectedRegion;
                        const provMatch = isNcr ? true : (!selectedProvince || h.province === selectedProvince);
                        const cityMatch = h.municipality === selectedCity;
                        const lvlMatch = (lvl === 'bgy' || lvl === 'barangay');

                        return regionMatch && provMatch && cityMatch && lvlMatch;
                    })
                    .map(i => i.name)
            )].filter(Boolean).sort((a, b) => a.localeCompare(b));

            if (bgySelect) {
                bgySelect.innerHTML = `<option value="">All Barangays</option>` + 
                    filteredBarangays.map(b => `<option value="${b}">${b}</option>`).join('');
                bgySelect.disabled = false;
            }

            renderPsgcTool();
        }

        function resetPsgcFilters() {
            const regSelect = document.getElementById('psgcRegionSelect');
            const provSelect = document.getElementById('psgcProvinceSelect');
            const citySelect = document.getElementById('psgcCitySelect');
            const bgySelect = document.getElementById('psgcBarangaySelect');
            const searchInput = document.getElementById('psgcToolSearch');

            if (regSelect) regSelect.value = '';
            if (provSelect) { provSelect.innerHTML = `<option value="">All Provinces</option>`; provSelect.disabled = true; }
            if (citySelect) { citySelect.innerHTML = `<option value="">All Cities/Municipalities</option>`; citySelect.disabled = true; }
            if (bgySelect) { bgySelect.innerHTML = `<option value="">All Barangays</option>`; bgySelect.disabled = true; }
            if (searchInput) searchInput.value = '';

            pageState.psgc = 1;
            renderPsgcTool();
        }

        function switchTab(tabId) {
            document.querySelectorAll('.view-section').forEach(el => el.classList.add('hidden'));
            document.getElementById(`view-${tabId}`)?.classList.remove('hidden');

            document.querySelectorAll('.nav-btn').forEach(btn => {
                btn.classList.remove('bg-gov-blue', 'text-white', 'shadow');
                btn.classList.add('text-slate-300');
            });
            const activeBtn = document.getElementById(`nav-${tabId}`);
            if (activeBtn) activeBtn.classList.add('bg-gov-blue', 'text-white', 'shadow');

            if (tabId === 'unified') renderUnifiedResults();
            if (tabId === 'psic') renderPsicTool();
            if (tabId === 'psoc') renderPsocTool();
            if (tabId === 'pcoicop') renderPcoicopTool();
            if (tabId === 'pscc') renderPsccTool();
            if (tabId === 'psgc') renderPsgcTool();
        }

        function applyUnifiedTag(term) {
            const input = document.getElementById('unifiedSearchInput');
            if (input) {
                input.value = term;
                renderUnifiedResults();
            }
        }

        // Shared Pagination UI Generator
        function renderPagination(tool, totalItems, limit, currentPage) {
            let container = document.getElementById(`${tool}Pagination`);
            
            if (!container) return;

            const totalPages = Math.ceil(totalItems / limit);
            if (totalPages <= 1) {
                container.innerHTML = '';
                return;
            }

            const start = (currentPage - 1) * limit + 1;
            const end = Math.min(currentPage * limit, totalItems);

            container.innerHTML = `
                <span class="text-xs text-slate-500 font-medium">
                    Showing <strong class="text-slate-800">${start}-${end}</strong> of <strong class="text-slate-800">${totalItems}</strong> results
                </span>
                <div class="flex items-center space-x-2">
                    <button onclick="changePage('${tool}', ${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''} 
                        class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition flex items-center space-x-1">
                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                        <span>Previous</span>
                    </button>
                    <span class="text-xs font-bold text-slate-600 px-2">Page ${currentPage} of ${totalPages}</span>
                    <button onclick="changePage('${tool}', ${currentPage + 1})" ${currentPage >= totalPages ? 'disabled' : ''} 
                        class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition flex items-center space-x-1">
                        <span>Next</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </button>
                </div>
            `;
        }

        function changePage(tool, newPage) {
            pageState[tool] = newPage;
            if (tool === 'psic') renderPsicTool();
            if (tool === 'psoc') renderPsocTool();
            if (tool === 'pcoicop') renderPcoicopTool();
            if (tool === 'pscc') renderPsccTool();
            if (tool === 'psgc') renderPsgcTool();
            
            document.getElementById(`view-${tool}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // Render Cross-Search Results (No Pagination)
        function renderUnifiedResults() {
            const query = (document.getElementById('unifiedSearchInput')?.value || '').trim();
            const limit = parseInt(document.getElementById('unifiedLimit')?.value || '10', 10);

            const psicContainer = document.getElementById('unifiedPsicContainer');
            const psocContainer = document.getElementById('unifiedPsocContainer');
            const cardsSection = document.getElementById('directoryCardsSection');
            const clearBtn = document.getElementById('unifiedClearBtn');

            if (!query) {
                if (clearBtn) clearBtn.classList.add('hidden');
                if (cardsSection) cardsSection.classList.remove('hidden');

                if (document.getElementById('psicMatchBadge')) document.getElementById('psicMatchBadge').textContent = `PSIC: 0`;
                if (document.getElementById('psocMatchBadge')) document.getElementById('psocMatchBadge').textContent = `PSOC: 0`;
                if (psicContainer) psicContainer.innerHTML = `<p class="text-xs text-slate-400 p-4 border border-dashed rounded-xl text-center">Type a keyword above to search PSIC industry classifications.</p>`;
                if (psocContainer) psocContainer.innerHTML = `<p class="text-xs text-slate-400 p-4 border border-dashed rounded-xl text-center">Type a keyword above to search PSOC occupational classifications.</p>`;
                return;
            }

            if (clearBtn) clearBtn.classList.remove('hidden');
            if (cardsSection) cardsSection.classList.add('hidden');

            const q = query.toLowerCase();
            const psicMatches = psicData.filter(i => (i.title && i.title.toLowerCase().includes(q)) || (i.code && String(i.code).toLowerCase().includes(q)));
            const psocMatches = psocData.filter(i => (i.title && i.title.toLowerCase().includes(q)) || (i.code && String(i.code).toLowerCase().includes(q)));

            if (document.getElementById('psicMatchBadge')) document.getElementById('psicMatchBadge').textContent = `PSIC: ${psicMatches.length}`;
            if (document.getElementById('psocMatchBadge')) document.getElementById('psocMatchBadge').textContent = `PSOC: ${psocMatches.length}`;

            if (psicContainer) {
                psicContainer.innerHTML = psicMatches.slice(0, limit).map(item => `
                    <div onclick="copyCode('${item.code}', event)" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-purple-400 hover:shadow-md transition cursor-pointer group relative">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-bold bg-purple-100 text-purple-800 px-2.5 py-0.5 rounded border border-purple-200">${item.code}</span>
                            <div class="flex items-center space-x-1">
                                <button onclick="showDetailsModal('psic', '${item.code}', event)" title="View Details" class="text-slate-400 hover:text-purple-600 p-1.5 rounded-lg hover:bg-purple-50 transition">
                                    <i class="fa-solid fa-circle-info text-xs"></i>
                                </button>
                                <button onclick="copyCode('${item.code}', event)" title="Copy Code" class="text-slate-400 hover:text-purple-600 p-1.5 rounded-lg hover:bg-purple-50 transition">
                                    <i class="fa-regular fa-copy text-xs"></i>
                                </button>
                            </div>
                        </div>
                        <h4 class="font-bold text-slate-900 text-sm mt-2 group-hover:text-purple-700 transition">${item.title}</h4>
                        <p class="text-xs text-slate-500 mt-1 line-clamp-2">${item.description || ''}</p>
                    </div>
                `).join('') || `<p class="text-xs text-slate-400 p-4">No PSIC matches found for "${query}".</p>`;
            }

            if (psocContainer) {
                psocContainer.innerHTML = psocMatches.slice(0, limit).map(item => `
                    <div onclick="copyCode('${item.code}', event)" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-emerald-400 hover:shadow-md transition cursor-pointer group relative">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-bold bg-emerald-100 text-emerald-800 px-2.5 py-0.5 rounded border border-emerald-200">PSOC ${item.code}</span>
                            <div class="flex items-center space-x-1">
                                <button onclick="showDetailsModal('psoc', '${item.code}', event)" title="View Details" class="text-slate-400 hover:text-emerald-600 p-1.5 rounded-lg hover:bg-emerald-50 transition">
                                    <i class="fa-solid fa-circle-info text-xs"></i>
                                </button>
                                <button onclick="copyCode('${item.code}', event)" title="Copy Code" class="text-slate-400 hover:text-emerald-600 p-1.5 rounded-lg hover:bg-emerald-50 transition">
                                    <i class="fa-regular fa-copy text-xs"></i>
                                </button>
                            </div>
                        </div>
                        <h4 class="font-bold text-slate-900 text-sm mt-2 group-hover:text-emerald-700 transition">${item.title}</h4>
                        <p class="text-xs text-slate-500 mt-1 line-clamp-2">${item.description || ''}</p>
                    </div>
                `).join('') || `<p class="text-xs text-slate-400 p-4">No PSOC matches found for "${query}".</p>`;
            }
        }

        // Render PSIC Tool
        function renderPsicTool() {
            const query = (document.getElementById('psicToolSearch')?.value || '').toLowerCase().trim();
            const limit = parseInt(document.getElementById('psicLimit')?.value || '10', 10);
            const container = document.getElementById('psicToolContainer');
            if (!container) return;

            if (!query) {
                container.innerHTML = `<p class="text-xs text-slate-400 p-6 border border-dashed rounded-xl text-center">Type a keyword or PSIC code above to begin searching.</p>`;
                renderPagination('psic', 0, limit, 1);
                return;
            }

            const matches = psicData.filter(i => 
                (i.title && i.title.toLowerCase().includes(query)) || 
                (i.code && String(i.code).toLowerCase().includes(query)) ||
                (i.description && i.description.toLowerCase().includes(query))
            );

            const page = pageState.psic;
            const paginated = matches.slice((page - 1) * limit, page * limit);

            container.innerHTML = paginated.map(i => `
                <div onclick="copyCode('${i.code}', event)" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm hover:border-purple-400 hover:shadow-md transition cursor-pointer group relative">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs font-bold text-purple-700 bg-purple-100 border border-purple-200 px-2.5 py-0.5 rounded">${i.code}</span>
                        <div class="flex items-center space-x-1">
                            <button onclick="showDetailsModal('psic', '${i.code}', event)" title="View Details" class="text-slate-400 hover:text-purple-600 p-1.5 rounded-lg hover:bg-purple-50 transition">
                                <i class="fa-solid fa-circle-info text-xs"></i>
                            </button>
                            <button onclick="copyCode('${i.code}', event)" title="Copy Code" class="text-slate-400 hover:text-purple-600 p-1.5 rounded-lg hover:bg-purple-50 transition">
                                <i class="fa-regular fa-copy text-xs"></i>
                            </button>
                        </div>
                    </div>
                    <h4 class="font-bold text-sm mt-2 group-hover:text-purple-700 transition">${i.title}</h4>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">${i.description || ''}</p>
                </div>
            `).join('') || `<p class="text-xs text-slate-400 p-4">No PSIC records found matching "${query}".</p>`;

            renderPagination('psic', matches.length, limit, page);
        }

        // Render PSOC Tool
        function renderPsocTool() {
            const query = (document.getElementById('psocToolSearch')?.value || '').toLowerCase().trim();
            const limit = parseInt(document.getElementById('psocLimit')?.value || '10', 10);
            const container = document.getElementById('psocToolContainer');
            if (!container) return;

            if (!query) {
                container.innerHTML = `<p class="text-xs text-slate-400 p-6 border border-dashed rounded-xl text-center">Type a job title or PSOC code above to begin searching.</p>`;
                renderPagination('psoc', 0, limit, 1);
                return;
            }

            const matches = psocData.filter(i => 
                (i.title && i.title.toLowerCase().includes(query)) || 
                (i.code && String(i.code).toLowerCase().includes(query)) ||
                (i.description && i.description.toLowerCase().includes(query))
            );

            const page = pageState.psoc;
            const paginated = matches.slice((page - 1) * limit, page * limit);

            container.innerHTML = paginated.map(i => `
                <div onclick="copyCode('${i.code}', event)" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm hover:border-emerald-400 hover:shadow-md transition cursor-pointer group relative">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs font-bold text-emerald-700 bg-emerald-100 border border-emerald-200 px-2.5 py-0.5 rounded">PSOC ${i.code}</span>
                        <div class="flex items-center space-x-1">
                            <button onclick="showDetailsModal('psoc', '${i.code}', event)" title="View Details" class="text-slate-400 hover:text-emerald-600 p-1.5 rounded-lg hover:bg-emerald-50 transition">
                                <i class="fa-solid fa-circle-info text-xs"></i>
                            </button>
                            <button onclick="copyCode('${i.code}', event)" title="Copy Code" class="text-slate-400 hover:text-emerald-600 p-1.5 rounded-lg hover:bg-emerald-50 transition">
                                <i class="fa-regular fa-copy text-xs"></i>
                            </button>
                        </div>
                    </div>
                    <h4 class="font-bold text-sm mt-2 group-hover:text-emerald-700 transition">${i.title}</h4>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">${i.description || ''}</p>
                </div>
            `).join('') || `<p class="text-xs text-slate-400 p-4">No PSOC records found matching "${query}".</p>`;

            renderPagination('psoc', matches.length, limit, page);
        }

        // Optimized PSGC Tool Renderer with Dynamic Hierarchy Tags & NCR Bypass Support
        function renderPsgcTool() {
            const query = (document.getElementById('psgcToolSearch')?.value || '').toLowerCase().trim();
            const limit = parseInt(document.getElementById('psgcLimit')?.value || '10', 10);
            const container = document.getElementById('psgcToolContainer');
            if (!container) return;

            const selectedRegion = document.getElementById('psgcRegionSelect')?.value || '';
            const selectedProvince = document.getElementById('psgcProvinceSelect')?.value || '';
            const selectedCity = document.getElementById('psgcCitySelect')?.value || '';
            const selectedBarangay = document.getElementById('psgcBarangaySelect')?.value || '';

            const isNcr = isNcrRegion(selectedRegion);

            let matches = psgcData.filter(i => {
                const hierarchy = getPsgcHierarchy(i);

                if (selectedRegion && hierarchy.region !== selectedRegion) return false;
                if (!isNcr && selectedProvince && hierarchy.province !== selectedProvince) return false;
                if (selectedCity && hierarchy.municipality !== selectedCity) return false;
                if (selectedBarangay && i.name !== selectedBarangay) return false;

                if (!query) return true;

                return (i.name && i.name.toLowerCase().includes(query)) ||
                       (i.code && String(i.code).includes(query)) ||
                       (hierarchy.region && hierarchy.region.toLowerCase().includes(query)) ||
                       (hierarchy.province && hierarchy.province.toLowerCase().includes(query)) ||
                       (hierarchy.municipality && hierarchy.municipality.toLowerCase().includes(query));
            });

            if (matches.length === 0) {
                container.innerHTML = `<p class="text-xs text-slate-400 p-6 border border-dashed rounded-xl text-center">No PSGC locations found matching your filter or search query.</p>`;
                renderPagination('psgc', 0, limit, 1);
                return;
            }

            matches.sort((a, b) => {
                const hA = getPsgcHierarchy(a);
                const hB = getPsgcHierarchy(b);

                const regComp = hA.region.localeCompare(hB.region);
                if (regComp !== 0) return regComp;

                const munComp = hA.municipality.localeCompare(hB.municipality);
                if (munComp !== 0) return munComp;

                return (a.name || '').localeCompare(b.name || '');
            });

            const page = pageState.psgc;
            const paginated = matches.slice((page - 1) * limit, page * limit);

            container.innerHTML = paginated.map(i => {
                const code = String(i.code).trim();
                const hierarchy = getPsgcHierarchy(i);

                // Hide higher level badges dynamically based on active filter levels
                const showRegionBadge = !selectedProvince && !selectedCity && !selectedBarangay && hierarchy.region;
                const showProvinceBadge = !isNcr && !selectedCity && !selectedBarangay && hierarchy.province;
                const showCityBadge = !selectedBarangay && hierarchy.municipality;

                return `
                    <div onclick="copyCode('${code}', event)" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm hover:border-amber-400 hover:shadow-md transition space-y-2 cursor-pointer group relative">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <span class="font-mono text-xs font-bold text-amber-900 bg-amber-100 px-2.5 py-1 rounded-lg border border-amber-200">${code}</span>
                            <div class="flex items-center space-x-1.5">
                                <span class="text-[10px] uppercase font-extrabold tracking-wider bg-slate-100 text-slate-700 px-2 py-0.5 rounded">${i.level || 'Location'}</span>
                                <button onclick="showDetailsModal('psgc', '${code}', event)" title="View Details" class="text-slate-400 hover:text-amber-600 p-1 rounded-lg hover:bg-amber-50 transition">
                                    <i class="fa-solid fa-circle-info text-xs"></i>
                                </button>
                                <button onclick="copyCode('${code}', event)" title="Copy Code" class="text-slate-400 hover:text-amber-600 p-1 rounded-lg hover:bg-amber-50 transition">
                                    <i class="fa-regular fa-copy text-xs"></i>
                                </button>
                            </div>
                        </div>
                        <h4 class="font-bold text-slate-900 text-base group-hover:text-amber-700 transition">${i.name}</h4>
                        
                        <!-- Hierarchy context tags (conditionally rendered) -->
                        ${(showRegionBadge || showProvinceBadge || showCityBadge) ? `
                        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 text-xs text-slate-500 font-medium">
                            ${showRegionBadge ? `
                            <span class="inline-flex items-center space-x-1 bg-amber-50 text-amber-800 px-2 py-1 rounded border border-amber-200/60 font-semibold">
                                <i class="fa-solid fa-map-pin text-amber-500 text-[10px]"></i>
                                <span>${hierarchy.region}</span>
                            </span>` : ''}
                            ${showProvinceBadge ? `
                            <span class="inline-flex items-center space-x-1 bg-slate-50 px-2 py-1 rounded border border-slate-200">
                                <span class="text-slate-400 font-normal">Prov:</span>
                                <span class="font-semibold text-slate-700">${hierarchy.province}</span>
                            </span>` : ''}
                            ${showCityBadge ? `
                            <span class="inline-flex items-center space-x-1 bg-slate-50 px-2 py-1 rounded border border-slate-200">
                                <span class="text-slate-400 font-normal">Muni/City:</span>
                                <span class="font-semibold text-slate-700">${hierarchy.municipality}</span>
                            </span>` : ''}
                        </div>` : ''}
                    </div>
                `;
            }).join('');

            renderPagination('psgc', matches.length, limit, page);
        }

        // Render PCOICOP Tool Page
        function renderPcoicopTool() {
            const searchInput = document.getElementById('pcoicopToolSearch');
            const container = document.getElementById('pcoicopToolContainer');
            if (!searchInput || !container) return;

            const query = searchInput.value.trim().toLowerCase();
            const limit = parseInt(document.getElementById('pcoicopLimit')?.value || '10', 10);

            if (!query) {
                container.innerHTML = `<p class="text-xs text-slate-400 p-6 border border-dashed rounded-xl text-center">Type a keyword or PCOICOP code above to begin searching.</p>`;
                renderPagination('pcoicop', 0, limit, 1);
                return;
            }

            const matches = pcoicopData.filter(i => {
                if (!i) return false;
                const codeStr = String(i.code || '').toLowerCase();
                const titleStr = String(i.title || '').toLowerCase();
                const descStr = String(i.description || '').toLowerCase();
                const keywordsStr = Array.isArray(i.keywords) ? i.keywords.join(' ').toLowerCase() : '';

                return codeStr.includes(query) || titleStr.includes(query) || descStr.includes(query) || keywordsStr.includes(query);
            });

            const page = pageState.pcoicop;
            const paginated = matches.slice((page - 1) * limit, page * limit);

            if (matches.length === 0) {
                container.innerHTML = `<p class="text-xs text-slate-400 p-4">No PCOICOP records found matching "${query}".</p>`;
                renderPagination('pcoicop', 0, limit, 1);
                return;
            }

            container.innerHTML = paginated.map(i => `
                <div onclick="copyCode('${i.code}', event)" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm hover:border-cyan-400 hover:shadow-md transition cursor-pointer group relative">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs font-bold text-cyan-700 bg-cyan-100 border border-cyan-200 px-2.5 py-0.5 rounded">PCOICOP ${i.code}</span>
                        <div class="flex items-center space-x-1">
                            <button onclick="showDetailsModal('pcoicop', '${i.code}', event)" title="View Details" class="text-slate-400 hover:text-cyan-600 p-1.5 rounded-lg hover:bg-cyan-50 transition">
                                <i class="fa-solid fa-circle-info text-xs"></i>
                            </button>
                            <button onclick="copyCode('${i.code}', event)" title="Copy Code" class="text-slate-400 hover:text-cyan-600 p-1.5 rounded-lg hover:bg-cyan-50 transition">
                                <i class="fa-regular fa-copy text-xs"></i>
                            </button>
                        </div>
                    </div>
                    <h4 class="font-bold text-sm mt-2 group-hover:text-cyan-700 transition">${i.title || 'Untitled'}</h4>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">${i.description || ''}</p>
                </div>
            `).join('');

            renderPagination('pcoicop', matches.length, limit, page);
        }

        // Render PSCC Tool Page
        function renderPsccTool() {
            const searchInput = document.getElementById('psccToolSearch');
            const container = document.getElementById('psccToolContainer');
            if (!searchInput || !container) return;

            const query = searchInput.value.trim().toLowerCase();
            const limit = parseInt(document.getElementById('psccLimit')?.value || '10', 10);

            if (!query) {
                container.innerHTML = `<p class="text-xs text-slate-400 p-6 border border-dashed rounded-xl text-center">Type a commodity or PSCC code above to begin searching.</p>`;
                renderPagination('pscc', 0, limit, 1);
                return;
            }

            const matches = psccData.filter(i => {
                if (!i) return false;
                const codeStr = String(i.code || '').toLowerCase();
                const titleStr = String(i.title || '').toLowerCase();
                const descStr = String(i.description || '').toLowerCase();

                return codeStr.includes(query) || titleStr.includes(query) || descStr.includes(query);
            });

            const page = pageState.pscc;
            const paginated = matches.slice((page - 1) * limit, page * limit);

            if (matches.length === 0) {
                container.innerHTML = `<p class="text-xs text-slate-400 p-4">No PSCC records found matching "${query}".</p>`;
                renderPagination('pscc', 0, limit, 1);
                return;
            }

            container.innerHTML = paginated.map(i => `
                <div onclick="copyCode('${i.code}', event)" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm hover:border-rose-400 hover:shadow-md transition cursor-pointer group relative">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs font-bold text-rose-700 bg-rose-100 border border-rose-200 px-2.5 py-0.5 rounded">PSCC ${i.code}</span>
                        <div class="flex items-center space-x-1">
                            <button onclick="showDetailsModal('pscc', '${i.code}', event)" title="View Details" class="text-slate-400 hover:text-rose-600 p-1.5 rounded-lg hover:bg-rose-50 transition">
                                <i class="fa-solid fa-circle-info text-xs"></i>
                            </button>
                            <button onclick="copyCode('${i.code}', event)" title="Copy Code" class="text-slate-400 hover:text-rose-600 p-1.5 rounded-lg hover:bg-rose-50 transition">
                                <i class="fa-regular fa-copy text-xs"></i>
                            </button>
                        </div>
                    </div>
                    <h4 class="font-bold text-sm mt-2 group-hover:text-rose-700 transition">${i.title || 'Untitled'}</h4>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">${i.description || ''}</p>
                </div>
            `).join('');

            renderPagination('pscc', matches.length, limit, page);
        }

        function toggleSyncModal() {
            document.getElementById('syncModal').classList.toggle('hidden');
        }

        ['psic', 'psoc', 'pcoicop', 'pscc', 'psgc'].forEach(tool => {
            document.getElementById(`${tool}ToolSearch`)?.addEventListener('input', () => {
                pageState[tool] = 1;
            });
            document.getElementById(`${tool}Limit`)?.addEventListener('change', () => {
                pageState[tool] = 1;
            });
        });

        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('unifiedSearchInput')?.addEventListener('input', renderUnifiedResults);
            document.getElementById('psicToolSearch')?.addEventListener('input', renderPsicTool);
            document.getElementById('psocToolSearch')?.addEventListener('input', renderPsocTool);
            document.getElementById('pcoicopToolSearch')?.addEventListener('input', renderPcoicopTool);
            document.getElementById('psccToolSearch')?.addEventListener('input', renderPsccTool);
            document.getElementById('psgcToolSearch')?.addEventListener('input', renderPsgcTool);

            initPsgcDropdowns();
            renderUnifiedResults();
        });

        function copyCode(code, event) {
            if (event) event.stopPropagation();
            navigator.clipboard.writeText(code).then(() => {
                const toast = document.createElement('div');
                toast.className = 'fixed bottom-5 right-5 bg-slate-900 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-2xl z-50 flex items-center space-x-2 animate-bounce';
                toast.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-400"></i><span>Copied ${code} to clipboard!</span>`;
                document.body.appendChild(toast);
                setTimeout(() => toast.remove(), 2500);
            });
        }

        function showDetailsModal(type, code, event) {
            if (event) event.stopPropagation();

            let item = null;
            if (type === 'psic') item = psicData.find(i => String(i.code) === String(code));
            else if (type === 'psoc') item = psocData.find(i => String(i.code) === String(code));
            else if (type === 'pcoicop') item = pcoicopData.find(i => String(i.code) === String(code));
            else if (type === 'pscc') item = psccData.find(i => String(i.code) === String(code));
            else if (type === 'psgc') item = psgcData.find(i => String(i.code) === String(code));

            if (!item) return;

            const modal = document.getElementById('detailsModal');
            const badge = document.getElementById('modalBadge');
            const modalType = document.getElementById('modalType');
            const title = document.getElementById('modalTitle');
            const sectionTitle = document.getElementById('modalSectionTitle');
            const desc = document.getElementById('modalDescription');
            const extraFields = document.getElementById('modalExtraFields');
            const copyBtn = document.getElementById('modalCopyBtn');

            const psocMajorGroups = {
                '1': 'Major Group 1 - MANAGERS',
                '2': 'Major Group 2 - PROFESSIONALS',
                '3': 'Major Group 3 - TECHNICIANS AND ASSOCIATE PROFESSIONALS',
                '4': 'Major Group 4 - CLERICAL SUPPORT WORKERS',
                '5': 'Major Group 5 - SERVICE AND SALES WORKERS',
                '6': 'Major Group 6 - SKILLED AGRICULTURAL, FORESTRY AND FISHERY WORKERS',
                '7': 'Major Group 7 - CRAFT AND RELATED TRADES WORKERS',
                '8': 'Major Group 8 - PLANT AND MACHINE OPERATORS AND ASSEMBLERS',
                '9': 'Major Group 9 - ELEMENTARY OCCUPATIONS',
                '0': 'Major Group 0 - ARMED FORCES OCCUPATIONS'
            };

            modalType.textContent = type.toUpperCase() + ' CLASSIFICATION';
            title.textContent = item.title || item.name || 'No Title Provided';
            desc.textContent = item.description || item.rawDescription || 'No detailed description available for this classification code.';
            badge.textContent = item.code || code;

            let formattedSectionHtml = '';
            const levelStr = item.level ? ` (${item.level})` : '';

            if (type === 'psic') {
                badge.className = 'font-mono text-xs font-bold px-3 py-1 rounded-full bg-purple-100 text-purple-800 border border-purple-200';
                const secLetter = item.section ? `Section: ` : '';
                const secName = item.section_title || item.section || 'General Category';
                formattedSectionHtml = `<span class="text-purple-700 font-bold">${secLetter}</span>${secName} <span class="text-xs text-slate-400 font-normal">${levelStr}</span>`;

                extraFields.innerHTML = `
                    <div class="bg-slate-100 p-2.5 rounded-xl">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Code Level</span>
                        <span class="font-bold text-slate-700">${item.level || 'Sub-Class'}</span>
                    </div>
                    <div class="bg-slate-100 p-2.5 rounded-xl">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Section</span>
                        <span class="font-bold text-slate-700">${item.section || 'A'}</span>
                    </div>
                `;
            } else if (type === 'psoc') {
                badge.className = 'font-mono text-xs font-bold px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200';
                const firstDigit = String(item.code).replace(/[^0-9]/g, '').substring(0, 1);
                const mgTitle = item.section_title || psocMajorGroups[item.majorGroup] || psocMajorGroups[firstDigit] || 'Major Group 1 - MANAGERS';

                formattedSectionHtml = `<span class="text-emerald-700 font-bold">${mgTitle}</span> <span class="text-xs text-slate-400 font-normal">${levelStr}</span>`;

                extraFields.innerHTML = `
                    <div class="bg-slate-100 p-2.5 rounded-xl">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Code Level</span>
                        <span class="font-bold text-slate-700">${item.level || 'Unit Group'}</span>
                    </div>
                    <div class="bg-slate-100 p-2.5 rounded-xl">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">2008 ISCO Code</span>
                        <span class="font-bold text-slate-700">${item.isco || item.code}</span>
                    </div>
                `;
            } else if (type === 'pcoicop') {
                badge.className = 'font-mono text-xs font-bold px-3 py-1 rounded-full bg-cyan-100 text-cyan-800 border border-cyan-200';
                formattedSectionHtml = `<span class="text-cyan-700 font-bold">Consumption Classification</span> <span class="text-xs text-slate-400 font-normal">${levelStr}</span>`;

                extraFields.innerHTML = `
                    <div class="bg-slate-100 p-2.5 rounded-xl">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Code Level</span>
                        <span class="font-bold text-slate-700">${item.level || 'Division'}</span>
                    </div>
                `;
            } else if (type === 'pscc') {
                badge.className = 'font-mono text-xs font-bold px-3 py-1 rounded-full bg-rose-100 text-rose-800 border border-rose-200';
                formattedSectionHtml = `<span class="text-rose-700 font-bold">Commodity & Goods</span> <span class="text-xs text-slate-400 font-normal">${levelStr}</span>`;

                extraFields.innerHTML = `
                    <div class="bg-slate-100 p-2.5 rounded-xl">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Code Level</span>
                        <span class="font-bold text-slate-700">${item.level || 'Commodity'}</span>
                    </div>
                    ${item.unit ? `
                    <div class="bg-slate-100 p-2.5 rounded-xl">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Unit</span>
                        <span class="font-bold text-slate-700">${item.unit}</span>
                    </div>` : ''}
                `;
            } else if (type === 'psgc') {
                badge.className = 'font-mono text-xs font-bold px-3 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-200';
                const hierarchy = getPsgcHierarchy(item);
                formattedSectionHtml = `<span class="text-amber-700 font-bold">${hierarchy.region}</span> <span class="text-xs text-slate-400 font-normal">${levelStr}</span>`;

                extraFields.innerHTML = `
                    <div class="bg-slate-100 p-2.5 rounded-xl">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Level</span>
                        <span class="font-bold text-slate-700">${item.level || 'Location'}</span>
                    </div>
                    ${hierarchy.province ? `
                    <div class="bg-slate-100 p-2.5 rounded-xl">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Province</span>
                        <span class="font-bold text-slate-700">${hierarchy.province}</span>
                    </div>` : ''}
                    ${hierarchy.municipality ? `
                    <div class="bg-slate-100 p-2.5 rounded-xl">
                        <span class="block text-[10px] uppercase font-bold text-slate-400">Municipality/City</span>
                        <span class="font-bold text-slate-700">${hierarchy.municipality}</span>
                    </div>` : ''}
                `;
            }

            sectionTitle.innerHTML = formattedSectionHtml;
            copyBtn.setAttribute('onclick', `copyCode('${item.code || code}')`);
            modal.classList.remove('hidden');
        }

        function closeDetailsModal() {
            document.getElementById('detailsModal').classList.add('hidden');
        }
    </script>
</body>
</html>