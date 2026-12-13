# Creates the GitHub Issues (from docs/user-stories.md) and the Project board.
# Needs the GitHub CLI, logged in with project access:
#   winget install GitHub.cli
#   gh auth login
#   gh auth refresh -s project
# Then, from the motocare folder:  powershell -ExecutionPolicy Bypass -File docs/github-setup.ps1

$ErrorActionPreference = 'Stop'
$repo = 'wignacio147203tc-cmyk/IT-14-FINAL_PROJECT_MOTOCARE'
$owner = 'wignacio147203tc-cmyk'

$labels = @{
    auth = '1d76db'; core = '0e8a16'; logic = 'b45309'; import = '5319e7'; devops = '0052cc'; final = 'cccccc'
}
foreach ($name in $labels.Keys) {
    gh label create $name --repo $repo --color $labels[$name] --force | Out-Null
}

# Split docs/user-stories.md into one issue per "### N. Title" section.
$text = Get-Content -Raw -Encoding utf8 (Join-Path $PSScriptRoot 'user-stories.md')
$table = @{}
foreach ($m in [regex]::Matches($text, '(?m)^\| (\d+) \| [^|]+\| (\w+) \| ([^|]+) \|$')) {
    $table[$m.Groups[1].Value] = @{ label = $m.Groups[2].Value; done = $m.Groups[3].Value.Trim() -eq 'Done' }
}
$sections = [regex]::Matches($text, '(?ms)^### (\d+)\. (.+?)\r?\n(.+?)(?=^### |\z)')

$project = gh project create --owner $owner --title 'MotoCare MVP' --format json | ConvertFrom-Json
Write-Host "Project board: $($project.url)"

foreach ($s in $sections) {
    $n = $s.Groups[1].Value
    $title = $s.Groups[2].Value.Trim()
    $body = $s.Groups[3].Value.Trim()
    $url = gh issue create --repo $repo --title $title --body $body --label $table[$n].label
    gh project item-add $project.number --owner $owner --url $url | Out-Null
    if ($table[$n].done) {
        gh issue close $url --reason completed | Out-Null
    }
    Write-Host "#$n $title -> $url"
}

gh project link $project.number --owner $owner --repo $repo | Out-Null
Write-Host "Done. Open the board, add a Board view grouped by Status, and check the Done column."
