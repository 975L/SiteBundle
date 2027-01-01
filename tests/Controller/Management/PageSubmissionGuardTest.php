<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests\Controller\Management;

use c975L\SiteBundle\Controller\Management\PageCrudController;
use PHPUnit\Framework\TestCase;

// Submissions over max_input_vars drop blocks silently and read as removals, so refuse whole; checked from source
class PageSubmissionGuardTest extends TestCase
{
    public function testTheTruncationGuardComesBeforeAnythingIsRemoved(): void
    {
        $listener = $this->preSubmitListener();

        $guard = strpos($listener, 'SubmissionIntegrity::isTruncated');
        $prune = strpos($listener, 'CollectionReconciler::pruneRemoved');
        $normalize = strpos($listener, "\$data['blocks'] = []");

        $this->assertNotFalse($guard, 'PageCrudController no longer checks the submission against max_input_vars: a truncated body deletes every block that fell past the cut.');
        $this->assertNotFalse($prune);
        $this->assertNotFalse($normalize);

        $this->assertLessThan($prune, $guard, 'The truncation guard runs after the blocks have already been pruned.');
        $this->assertLessThan($normalize, $guard, 'The truncation guard runs after the absent key has already been normalized to an empty collection.');
    }

    // A guard that only skipped the pruning would save the page half-written; the error is what refuses it whole
    public function testTheGuardReportsAndStops(): void
    {
        $listener = $this->preSubmitListener();
        $guard = $this->truncationGuard($listener);

        $this->assertStringContainsString('addError', $guard, 'A truncated submission is dropped silently instead of telling the editor why nothing was saved.');
        $this->assertStringContainsString('text.page_submission_truncated', $guard);
        $this->assertStringContainsString('return;', $guard, 'The guard does not stop the listener, so what follows still runs on a truncated body.');
    }

    // Every locale carries the message, an untranslated key being what the editor would otherwise read
    public function testTheMessageIsTranslatedInEveryLocale(): void
    {
        foreach (['en', 'es', 'fr', 'it', 'no', 'pt', 'sv', 'nl', 'de', 'fi', 'da', 'pl', 'el', 'cs', 'hu', 'ro', 'sk', 'bg', 'hr', 'sl', 'et', 'lv', 'lt', 'is'] as $locale) {
            $path = \dirname(__DIR__, 3) . '/translations/site.' . $locale . '.xlf';
            $this->assertFileExists($path);

            $xliff = (string) file_get_contents($path);
            $this->assertStringContainsString('<source>text.page_submission_truncated</source>', $xliff, sprintf('"%s" carries no translation for the truncated-submission message.', basename($path)));
            $this->assertStringContainsString('%limit%', substr($xliff, (int) strpos($xliff, 'text.page_submission_truncated'), 600), sprintf('"%s" drops the "%%limit%%" placeholder, so the message never says which limit was reached.', basename($path)));
        }
    }

    // The guard's block cut at the following statement, so a later "return;" cannot satisfy it
    private function truncationGuard(string $listener): string
    {
        $start = strpos($listener, 'SubmissionIntegrity::isTruncated');
        $this->assertNotFalse($start);

        $end = strpos($listener, '$event->getForm()->getData()', $start);
        $this->assertNotFalse($end, 'The guard is no longer followed by the pruning it protects, so its own block cannot be told apart.');

        return substr($listener, $start, $end - $start);
    }

    // The PRE_SUBMIT closure of createEditFormBuilder(), read off the file itself
    private function preSubmitListener(): string
    {
        $path = (string) new \ReflectionClass(PageCrudController::class)->getFileName();
        $source = (string) file_get_contents($path);

        $start = strpos($source, 'public function createEditFormBuilder');
        $this->assertNotFalse($start, 'PageCrudController no longer overrides createEditFormBuilder, which is where the guard lives.');

        $end = strpos($source, 'public function configureFields', $start);
        $this->assertNotFalse($end);

        return substr($source, $start, $end - $start);
    }
}
