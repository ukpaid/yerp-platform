<?php
// press-api.php
// Simple JSON API for YERP-Naija press mentions.
// Calls NewsAPI + Google News RSS and returns a merged list.

// ---------- CONFIG ----------
$NEWSAPI_KEY = 'PUT_YOUR_NEWSAPI_KEY_HERE'; // <-- change this

header('Content-Type: application/json; charset=utf-8');

// Allow browser caching for a short time (optional)
header('Cache-Control: max-age=600');

// Helper: normalize items to the shape the front-end expects
function normalize_item($title, $source, $url, $publishedAt, $excerpt, $type = 'news') {
    return array(
        'title'       => $title ?: '',
        'source'      => $source ?: '',
        'url'         => $url ?: '',
        'publishedAt' => $publishedAt ?: null,
        'excerpt'     => $excerpt ?: '',
        'type'        => $type ?: 'news'
    );
}

// ---------- A) Fetch from NewsAPI ----------
function fetch_newsapi_mentions($NEWSAPI_KEY) {
    if (empty($NEWSAPI_KEY)) return array();

    $q = urlencode(
    '(
        "YERP-Naija" OR
        "YERP-Naija" OR
        "YERP Naija" OR
        "YERP NAIJA" OR
        "yerp naija" OR
        "Youth Election Reform" OR
        "Youth-friendly electoral" OR
        "Youth electoral reform" OR
        "Youth-focused electoral" OR
        "Youth election strategy"
    )'
);

    $url = "https://newsapi.org/v2/everything?q={$q}&language=en&pageSize=20&sortBy=publishedAt&apiKey={$NEWSAPI_KEY}";

    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ));
    $resp = curl_exec($ch);
    if ($resp === false) {
        curl_close($ch);
        return array();
    }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status !== 200) {
        return array();
    }

    $data = json_decode($resp, true);
    if (!isset($data['articles']) || !is_array($data['articles'])) return array();

    $items = array();
    foreach ($data['articles'] as $a) {
        $items[] = normalize_item(
            isset($a['title']) ? $a['title'] : '',
            isset($a['source']['name']) ? $a['source']['name'] : '',
            isset($a['url']) ? $a['url'] : '',
            isset($a['publishedAt']) ? $a['publishedAt'] : '',
            isset($a['description']) ? $a['description'] : '',
            'news'
        );
    }
    return $items;
}

// ---------- B) Fetch from Google News RSS ----------
function fetch_rss_mentions() {
    $rss_url = 'https://news.google.com/rss/search?q=' . urlencode(
    '"YERP-Naija" OR "YERP NAIJA" OR "yerp naija" OR "YERP Naija" OR "Youth Election Reform" OR "Youth-friendly electoral" OR "Youth electoral reform" OR "Youth election strategy"'
) . '&hl=en-NG&gl=NG&ceid=NG:en';

    $items = array();

    $rss = @simplexml_load_file($rss_url);
    if ($rss === false || !isset($rss->channel->item)) {
        return $items;
    }

    foreach ($rss->channel->item as $entry) {
        $title = (string)$entry->title;
        $link  = (string)$entry->link;
        $date  = (string)$entry->pubDate;
        $desc  = strip_tags((string)$entry->description);

        // Try to extract outlet name from the title (everything after the last " - ")
$parts = explode(' - ', $title);
$cleanSource = count($parts) > 1 ? end($parts) : 'Google News RSS';

$items[] = normalize_item(
    $title,
    $cleanSource,
    $link,
    $date,
    $desc,
    'news'
);

    }

    return $items;
}

// ---------- MAIN ----------
// ---------- MAIN ----------
try {
    // 1) Manual “always include” mentions (you curate these)
    $manualMentions = array(
        normalize_item(
    'Making downloadable PVCs work for citizens: A youth perspective on access and citizen participation',
    'The Times Nigeria',
    'https://thetimesngr.com/making-downloadable-pvcs-work-for-citizens-a-youth-perspective-on-access-and-citizen-participation/',
    '2026-06-14',
    'A youth-focused analysis on how downloadable PVCs can improve voter access, reduce barriers to participation, and strengthen citizen participation in Nigeria’s elections.',
    'news'
),

normalize_item(
    'Making downloadable PVCs work for citizens: A youth perspective on access and participation',
    'The Guardian',
    'https://guardian.ng/opinion/making-downloadable-pvcs-work-for-citizens-a-youth-perspective-on-access-and-participation/',
    '2026-06-14',
    'Opinion piece highlighting the importance of clear implementation, public awareness, and youth-focused access around Nigeria’s downloadable PVC framework.',
    'news'
),

normalize_item(
    'Making downloadable PVCs work for citizens: A youth perspective on access and citizen participation',
    'Premium News Nigeria',
    'https://premiumnewsng.com/2026/06/14/making-downloadable-pvcs-work-for-citizens-a-youth-perspective-on-access-and-citizen-participation/?amp=1',
    '2026-06-14',
    'A civic commentary on the democratic opportunity of downloadable PVCs and the need for practical guidance to help young Nigerians participate.',
    'news'
),
        normalize_item(
            'YERP-NAIJA Raises Concern Over Electoral Act Amendment Amid Nationwide Protests',
            'Voice Tv Nigeria',
            'https://voicetvnigeria.ng/yerp-naija-raises-concern-over-electoral-act-amendment-amid-nationwide-protests/',
            '2026-02-13', // <-- put the real date here if you know it (YYYY-MM-DD)
            'In the wake of nationwide protests and an emergency plenary session convened at the National Assembly over the contentious amendment to Nigeria’s Electoral Act, civil society organisation YERP-NAIJA has expressed deep concern over the legislative process and its implications for the country’s democratic credibility.',
            'news'
        ),
        normalize_item(
            'Electoral Act Amendment: Real-Time Transmission Dispute Moves to Conference Committee',
            'Opinion Nigeria',
            'https://www.opinionnigeria.com/electoral-act-amendment-real-time-transmission-dispute-moves-to-conference-committee/',
            '2026-02-15', // <-- put the real date here if you know it (YYYY-MM-DD)
            'Tension rises at Nigeria’s National Assembly as Senate and House reconcile differences over real-time electronic transmission of election results in the Electoral Act Amendment Bill before 2027 polls.',
            'news'
        ),
        normalize_item(
            'North-West youths Urge National Assembly To Retain Mandatory Electronic Transmission of Election Results',
            'The Nation Voice',
            'https://thenationsvoice.com.ng/2026/02/13/north-west-youths-urge-national-assembly-to-retain-mandatory-electronic-transmission-of-election-results/',
            '2026-02-13', // <-- put the real date here if you know it (YYYY-MM-DD)
            'Youth groups in the North-West under the YERP Naija campaign have called on the National Assembly of Nigeria to retain the provision on mandatory electronic transmission of election results in the final Electoral Act, describing it as critical to safeguarding Nigeria’s democracy.',
            'news'
        ),
        normalize_item(
            'YERP-Naija Urges NASS to Adopt Mandatory Real-time Electronic Result Transmission',
            'n24International',
            'https://n24international.com/yerp-naija-urges-nass-to-adopt-mandatory-real-time-electronic-result-transmission/',
            '2026-02-14', // <-- put the real date here if you know it (YYYY-MM-DD)
            'The Youth Electoral Reform Project (YERP-Naija) Consortium has called on the National Assembly Electoral Bill Harmonisation Committee to adopt the mandatory electronic transmission of election results in real-time, as passed by the House of Representatives.',
            'news'
        ),
        normalize_item(
            'CSO urges NASS to adopt mandatory real-time e-transmission of results',
            'Peoples Gazette',
            'https://gazettengr.com/cso-urges-nass-to-adopt-mandatory-real-time-e-transmission-of-results/',
            '2026-02-14', // <-- put the real date here if you know it (YYYY-MM-DD)
            'A civil society organisation, the Youth Electoral Reform Project (YERP-Naija) Consortium, has urged the National Assembly Electoral Act Amendment Bill Conference Committee to adopt mandatory real-time electronic transmission of election results.',
            'news'
        ),
        normalize_item(
            'Group urges N’Assembly to adopt real-time electronic transmission of results',
            'Punch',
            'https://punchng.com/group-urges-nassembly-to-adopt-real-time-electronic-transmission-of-results/',
            '2026-02-13', // <-- put the real date here if you know it (YYYY-MM-DD)
            'The Youth Electoral Reform Project Consortium has urged the National Assembly Electoral Act amendment bill Conference Committee to adopt “mandatory electronic transmission of election results in real-time” as passed by the House of Representatives.',
            'news'
        ),
         normalize_item(
            'YERP-Naija Urges National Assembly to Mandate Real-Time Electronic Result Transmission',
            'Development News Network Media',
            'https://dnnmedia.ng/yerp-naija-urges-national-assembly-to-mandate-real-time-electronic-result-transmission/',
            '2026-02-13', // <-- put the real date here if you know it (YYYY-MM-DD)
            'As the National Assembly enters the final stages of amending Nigeria’s electoral framework, the Youth Electoral Reform Project (YERP-Naija) Consortium has called on the Conference Committee to adopt the House of Representatives’ version of the bill, which mandates the real-time electronic transmission of election results.',
            'news'
        ),
        normalize_item(
            'YERP-NAIJA Consortium Rejects Akpabio Led Nigerian Senate’s Decision On Electoral Act Amendment',
            'Treasure Newspaper',
            'https://treasurenewspaper.com.ng/yerp-naija-consortium-rejects-akpabio-led-nigerian-senates-decision-on-electoral-act-amendment/',
            '2026-02-06', // <-- put the real date here if you know it (YYYY-MM-DD)
            'A Youth-led Electoral Reform Project, VERP-Naija Consortium has formally rejected the Senator Godswill Akpabio led Nigerian Senate’s decision to throw away the most desired portion of the Country’s Electoral Act Amendment Bill, which is seeking to make real – time the electronic transmission of election results from polling units mandatory.',
            'news'
        ),
        normalize_item(
            'Constitution Amendment: NASS urged to prioritise passage of independent candidacy bill',
            'The Guardian',
            'https://guardian.ng/news/constitution-amendment-nass-urged-to-prioritise-passage-of-independent-candidacy-bill/',
            '2025-12-08', // <-- put the real date here if you know it (YYYY-MM-DD)
            'Youth groups under the Youth-led Electoral Reform Project (YERP_Naija) have urged the National Assembly to prioritise the passage of constitutional amendment bills that seek to introduce major changes to Nigeria’s electoral space.',
            'news'
        ),
         normalize_item(
            'Electoral Reforms: Vote youth-backed priorities, youths tell lawmakers',
            'Vanguard',
            'https://www.vanguardngr.com/2025/12/electoral-reforms-vote-youth-backed-priorities-youths-tell-lawmakers/',
            '2025-12-04', // <-- put the real date here if you know it (YYYY-MM-DD)
            'ABUJA – AHEAD of the National Assembly’s voting on amendments to the Constitution of the Federal Re public of Nigeria 1999...',
            'news'
        ),
        normalize_item(
            'A call to fast-track electoral reforms',
            'The Nation',
            'https://thenationonlineng.net/a-call-to-fast-track-electoral-reforms/',
            '2025-11-01', // <-- put the real date here if you know it (YYYY-MM-DD)
            'Opinion piece calling for accelerated electoral reforms aligned with YERP-Naija priorities.',
            'news'
        ),
        normalize_item(
        'Nigeria needs youth-friendly electoral strategies – group',
        'Premium News Nigeria',
        'https://premiumnewsng.com/2024/11/16/nigeria-needs-youth-friendly-electoral-strategies-in-nigeria-group/',
        '2024-11-16',
        'Report on a coalition calling for youth-friendly electoral strategies, including YERP-Naija demands.',
        'news'
    ),
    normalize_item(
        'NIGERIA AND ELECTORAL REFORM',
        'THIS DAY',
        'https://www.thisdaylive.com/2025/11/17/nigeria-and-electoral-reform/',
        '2025-11-17',
        'NIGERIA AND ELECTORAL REFORM. Politics | 1 week ago. Nigerian youth urge the National Assembly to',
        'news'
    ),
    normalize_item(
        'Senate deputy minority leader wants Nigerian elite to lead electoral reforms',
        'Nigerian Tribune',
        'https://tribuneonlineng.com/senate-deputy-minority-leader-wants-nigerian-elite-to-lead-electoral-reforms/',
        '2024-11-24',
        'Senate Deputy Minority Leader Lere Oyewumi has urged Nigerian elites to take a keen interest in and actively participate in the electoral process.',
        'news'
    ),
    normalize_item(
        '2027: Nigerian Youths Worry Over Delays In  NASS Timeline For Electoral Reforms',
        'INDEPENDENT',
        'https://independent.ng/2027-nigerian-youths-worry-over-delays-in-nass-timeline-for-electoral-reforms/',
        '2025-06-20',
        '“The YERP Naija campaign also calls on all Nigerian youth to actively participate in endeavors on improving Nigerias political...',
        'news'
    ),

        // You can add more manual articles here in the same format:
        // normalize_item('Title', 'Source', 'https://link', '2025-10-15', 'Short description', 'news'),
    );

    // 2) Auto-sourced mentions
    $fromNewsApi = fetch_newsapi_mentions($NEWSAPI_KEY);
    $fromRss     = fetch_rss_mentions();

    // 3) Merge them all
    $all = array_merge($manualMentions, $fromNewsApi, $fromRss);

    // De-duplicate by URL
    $byUrl = array();
    foreach ($all as $item) {
        $u = isset($item['url']) ? $item['url'] : '';
        if ($u === '') continue;
        $byUrl[$u] = $item; // last one wins
    }

    $merged = array_values($byUrl);

    // Sort newest first
    usort($merged, function($a, $b) {
        $ta = isset($a['publishedAt']) ? strtotime($a['publishedAt']) : 0;
        $tb = isset($b['publishedAt']) ? strtotime($b['publishedAt']) : 0;
        return $tb - $ta;
    });

    echo json_encode($merged);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('error' => 'failed_to_fetch_mentions'));
}

