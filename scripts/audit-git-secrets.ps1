[CmdletBinding()]
param(
    [switch]$SkipHistory
)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
Push-Location $repoRoot

try {
    git rev-parse --is-inside-work-tree *> $null
    if ($LASTEXITCODE -ne 0) {
        Write-Output 'Not a git repository.'
        exit 2
    }

    $findings = New-Object System.Collections.Generic.List[string]
    $envPattern = '(^|/)\.env(\.|$)'
    $examplePattern = '(^|/)\.env\.example$'

    $tracked = @(git ls-files)

    foreach ($file in $tracked) {
        if ($file -match $envPattern -and $file -notmatch $examplePattern) {
            $findings.Add("Tracked environment file: $file")
        }
    }

    if (-not $SkipHistory) {
        $historyFiles = @(git log --all --pretty=format: --name-only |
            Where-Object { $_ -and $_ -match $envPattern -and $_ -notmatch $examplePattern } |
            Sort-Object -Unique)

        foreach ($file in $historyFiles) {
            $commits = @(git log --all --pretty=format:'%h' -- $file | Where-Object { $_ } | Sort-Object -Unique)
            $commitList = if ($commits.Count -gt 0) { $commits -join ', ' } else { 'unknown' }
            $findings.Add("Environment file in git history: $file (commits: $commitList)")
        }
    }

    $secretPatterns = @(
        @{ Name = 'Private key block'; Pattern = '-----BEGIN (RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----' },
        @{ Name = 'AWS access key id'; Pattern = 'AKIA[0-9A-Z]{16}' },
        @{ Name = 'Stripe live secret key'; Pattern = 'sk_live_[0-9A-Za-z]{16,}' },
        @{ Name = 'GitHub personal access token'; Pattern = 'ghp_[0-9A-Za-z]{36}' },
        @{ Name = 'Slack token'; Pattern = 'xox[baprs]-[0-9A-Za-z-]{10,}' },
        @{ Name = 'Laravel APP_KEY literal'; Pattern = 'APP_KEY=base64:[A-Za-z0-9+/=]{40,}' }
    )

    $skipContent = @(
        'scripts/audit-git-secrets.ps1',
        'PROJECT_TRACKING/SECRET_ROTATION.md'
    )

    foreach ($file in $tracked) {
        if ($file -match $examplePattern) { continue }
        if ($skipContent -contains $file) { continue }
        if ($file -match '^(vendor|node_modules|public/build)/') { continue }
        if (-not (Test-Path -LiteralPath $file -PathType Leaf)) { continue }

        $item = Get-Item -LiteralPath $file
        if ($item.Length -gt 1MB) { continue }

        $content = Get-Content -LiteralPath $file -Raw -ErrorAction SilentlyContinue
        if ($null -eq $content) { continue }

        foreach ($rule in $secretPatterns) {
            if ($content -match $rule.Pattern) {
                $findings.Add("Possible $($rule.Name) in tracked file: $file")
            }
        }
    }

    if ($findings.Count -eq 0) {
        if ($SkipHistory) {
            Write-Output 'Secret audit passed: no tracked env files and no high-risk secret patterns found (history scan skipped).'
        } else {
            Write-Output 'Secret audit passed: no tracked env files, no env files in history, and no high-risk secret patterns found.'
        }
        exit 0
    }

    Write-Output "Secret audit found $($findings.Count) finding(s):"
    foreach ($finding in $findings) {
        Write-Output " - $finding"
    }
    Write-Output ''
    Write-Output 'See PROJECT_TRACKING/SECRET_ROTATION.md for rotation and history-purge steps.'
    exit 1
}
finally {
    Pop-Location
}
