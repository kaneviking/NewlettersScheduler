<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/ProviderNormalizer.php';


class SubscriberRotator
{
    private PDO                $pdo;
    private ProviderNormalizer $normalizer;
    private int                $batchSize;

    private array $buckets = [];

    private array $seenEmails = [];

    private array $providerCounts = [];

    private int $skippedCount = 0;

    public function __construct(int $batchSize = 5)
    {
        $this->pdo        = getConnection();
        $this->normalizer = new ProviderNormalizer();
        $this->batchSize  = $batchSize;
    }

    /**
     * Load all subscribers from DB and sort into provider buckets.
     */
    public function loadAndBucket(): void
    {
        // Reset state so this method is safe to call again
        $this->buckets        = [];
        $this->seenEmails     = [];
        $this->providerCounts = [];
        $this->skippedCount   = 0;

        $stmt = $this->pdo->query("
            SELECT id, userid, username, email
            FROM subscribers
            ORDER BY id ASC
        ");

        while ($row = $stmt->fetch()) {

            // Handle NULL email
            if ($row['email'] === null) {
                $this->skippedCount++;
                continue;
            }

            $email = strtolower(trim($row['email']));

            // Skip invalid email format
            if (!$this->normalizer->isValid($email)) {
                $this->skippedCount++;
                continue;
            }

            // Skip duplicates (DB enforces UNIQUE but be safe)
            if (isset($this->seenEmails[$email])) {
                $this->skippedCount++;
                continue;
            }

            $this->seenEmails[$email] = true;

            // Normalise to canonical provider
            $provider = $this->normalizer->normalize($email);

            // Store normalised email back on row for display
            $row['email']    = $email;
            $row['provider'] = $provider;

            $this->buckets[$provider][]  = $row;
            $this->providerCounts[$provider] = ($this->providerCounts[$provider] ?? 0) + 1;
        }

        // Sort buckets largest-first so the biggest providers
        // are spread evenly from the very first batch
        uasort($this->buckets, fn($a, $b) => count($b) - count($a));

        // Sort provider counts for display too
        arsort($this->providerCounts);
    }

    public function generateBatches(): \Generator
    {
        $this->loadAndBucket();

        $batch       = [];
        $batchNumber = 0;

        while (!empty($this->buckets)) {

            // One full pass through all active provider buckets
            foreach (array_keys($this->buckets) as $provider) {

                // Guard: bucket may have been emptied earlier in this loop
                if (empty($this->buckets[$provider])) {
                    unset($this->buckets[$provider]);
                    continue;
                }

                // Take ONE subscriber from this provider
                $batch[] = array_shift($this->buckets[$provider]);

                // Clean up exhausted bucket immediately
                if (empty($this->buckets[$provider])) {
                    unset($this->buckets[$provider]);
                }

                // Yield a full batch
                if (count($batch) === $this->batchSize) {
                    $batchNumber++;
                    yield $batchNumber => $batch;
                    $batch = [];
                }
            }
            // After one full round, loop again until all buckets empty
        }

        // Yield any remaining subscribers that didn't fill a complete batch.
        // EDGE CASE: at the end of the list, only one provider (e.g. hotmail)
        // may be left — we still send them, just in smaller/partial batches.
        if (!empty($batch)) {
            $batchNumber++;
            yield $batchNumber => $batch;
        }
    }

    public function getProviderCounts(): array
    {
        return $this->providerCounts;
    }

    public function getTotalLoaded(): int
    {
        return count($this->seenEmails);
    }

    public function getSkippedCount(): int
    {
        return $this->skippedCount;
    }

    public function getBatchSize(): int
    {
        return $this->batchSize;
    }
}
