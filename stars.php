<?php

require_once __DIR__ . '/../github-core/GitHubClient.php';

GitHubClient::checkGitignore();
$config = GitHubClient::loadConfig();

function parseArgs(array $argv): array
{
    $result = [
        'repo' => null,
        'compare' => null,
        'days' => 30,
        'top' => null
    ];
    
    $i = 1;
    while ($i < count($argv)) {
        $arg = $argv[$i];
        
        if (in_array($arg, ['--repo', '-r']) && isset($argv[$i + 1])) {
            $result['repo'] = $argv[++$i];
        } elseif (in_array($arg, ['--compare', '-c']) && isset($argv[$i + 1])) {
            $result['compare'] = explode(',', $argv[++$i]);
        } elseif (in_array($arg, ['--days', '-d']) && isset($argv[$i + 1])) {
            $result['days'] = (int)$argv[++$i];
        } elseif (in_array($arg, ['--top', '-t']) && isset($argv[$i + 1])) {
            $result['top'] = (int)$argv[++$i];
        }
        $i++;
    }
    
    return $result;
}

$args = parseArgs($argv);

function getRepoStars(GitHubClient $client): array
{
    $data = $client->request("/repos/{$client->getRepo()}");
    
    return [
        'repo' => $client->getRepo(),
        'stars' => $data['stargazers_count'],
        'forks' => $data['forks_count'],
        'watchers' => $data['watchers_count'],
        'open_issues' => $data['open_issues_count']
    ];
}

function getStarsHistory(GitHubClient $client, int $days = 30): array
{
    $data = $client->request("/repos/{$client->getRepo()}/stargazers", [
        'per_page' => 100
    ]);
    
    if (empty($data)) {
        return [];
    }
    
    usort($data, function($a, $b) {
        return strtotime($a['starred_at']) - strtotime($b['starred_at']);
    });
    
    $cutoffDate = date('Y-m-d', strtotime("-$days days"));
    $stats = [];
    $total = 0;
    
    foreach ($data as $star) {
        $date = substr($star['starred_at'], 0, 10);
        if ($date >= $cutoffDate) {
            if (!isset($stats[$date])) {
                $stats[$date] = 0;
            }
            $stats[$date]++;
        }
        $total++;
    }
    
    $result = [];
    $cumulative = $total - array_sum($stats);
    
    foreach ($stats as $date => $count) {
        $cumulative += $count;
        $result[] = [
            'date' => $date,
            'new_stars' => $count,
            'total_stars' => $cumulative
        ];
    }
    
    return $result;
}

function getTopRepos(GitHubClient $client, int $limit = 10): array
{
    $repoParts = explode('/', $client->getRepo());
    $owner = $repoParts[0];
    
    $data = $client->request("/users/$owner/repos", [
        'per_page' => 100,
        'sort' => 'stars',
        'direction' => 'desc'
    ]);
    
    $result = [];
    foreach (array_slice($data ?? [], 0, $limit) as $repo) {
        $result[] = [
            'repo' => $repo['full_name'],
            'stars' => $repo['stargazers_count'],
            'forks' => $repo['forks_count'],
            'language' => $repo['language'] ?? ''
        ];
    }
    
    return $result;
}

$reportPath = GitHubClient::createReportDir();
$timestamp = GitHubClient::getFileTimestamp();

echo "\n  Папка отчёта: github_reports/" . basename($reportPath) . "\n\n";

if ($args['top'] !== null) {
    $repoFullName = GitHubClient::getRepoFromConfig($config, $args['repo']);
    $client = new GitHubClient($config['token'], $repoFullName, $args['repo']);
    
    $topRepos = getTopRepos($client, $args['top']);
    
    $title = "Топ {$args['top']} репозиториев по звёздам";
    
    GitHubClient::saveCsv($topRepos, "$reportPath/github_stars_top_$timestamp.csv");
    GitHubClient::saveMarkdown($topRepos, "$reportPath/github_stars_top_$timestamp.md", $title);
    
    echo "  Топ репозиториев:\n";
    foreach ($topRepos as $i => $repo) {
        echo "    " . ($i + 1) . ". {$repo['repo']}: {$repo['stars']} ⭐\n";
    }
    echo "\n";
    
} elseif ($args['compare'] !== null) {
    $compareData = [];
    
    foreach ($args['compare'] as $repoAlias) {
        $repoFullName = GitHubClient::getRepoFromConfig($config, $repoAlias);
        $client = new GitHubClient($config['token'], $repoFullName, $repoAlias);
        
        $repoData = getRepoStars($client);
        $compareData[] = [
            'repo' => $repoData['repo'],
            'stars' => $repoData['stars'],
            'forks' => $repoData['forks'],
            'watchers' => $repoData['watchers']
        ];
        
        echo "  {$repoData['repo']}: {$repoData['stars']} ⭐ ({$repoData['forks']} 🍴)\n";
    }
    
    $title = "Сравнение репозиториев";
    
    GitHubClient::saveCsv($compareData, "$reportPath/github_stars_compare_$timestamp.csv");
    GitHubClient::saveMarkdown($compareData, "$reportPath/github_stars_compare_$timestamp.md", $title);
    echo "\n";
    
} else {
    $repoFullName = GitHubClient::getRepoFromConfig($config, $args['repo']);
    $client = new GitHubClient(
        $config['token'],
        $repoFullName,
        $args['repo'] ?? $config['default_repo'] ?? null
    );
    
    echo "  Репозиторий: {$client->getRepo()}\n\n";
    
    $repoData = getRepoStars($client);
    echo "  Текущие метрики:\n";
    echo "    - Звёзды: {$repoData['stars']}\n";
    echo "    - Форки: {$repoData['forks']}\n";
    echo "    - Watchers: {$repoData['watchers']}\n";
    echo "    - Open issues: {$repoData['open_issues']}\n\n";
    
    $history = getStarsHistory($client, $args['days']);
    
    if (!empty($history)) {
        $title = "История звёзд: {$client->getRepo()} ({$args['days']} дней)";
        
        GitHubClient::saveCsv($history, "$reportPath/github_stars_history_$timestamp.csv");
        GitHubClient::saveMarkdown($history, "$reportPath/github_stars_history_$timestamp.md", $title);
        
        $newStars = array_sum(array_column($history, 'new_stars'));
        echo "  За последние {$args['days']} дней: +$newStars звёзд\n";
    }
    echo "\n";
}

echo "  Создано файлов в github_reports/" . basename($reportPath) . "/\n";
