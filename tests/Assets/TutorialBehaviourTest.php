<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Tests\Assets;

use PHPUnit\Framework\Attributes\Group;

// assets/js/tutorial.js over one film of templates/collection/TutorialItem.html.twig, a url carrying its anchor
// The film is played by the visitor only, never by the dialog opening: play() is counted rather than read back from "paused", a headless browser refusing a play with no gesture and leaving it paused either way
#[Group('browser')]
class TutorialBehaviourTest extends JsCase
{
    // A url carrying the film's anchor opens its dialog on arrival, on the poster
    public function testArrivingOnTheFilmsAnchorOpensItWithoutPlayingIt(): void
    {
        $this->assertSame(
            ['open' => true, 'played' => 0],
            $this->film('return { open: root.querySelector("dialog").open, played: plays() };'),
            'The film either did not open on its anchor, or started on its own.'
        );
    }

    // A click on a step is the visitor's own gesture, which is what plays the film
    public function testAClickOnAStepPlaysTheFilmFromIt(): void
    {
        $this->assertSame(
            1,
            $this->film('root.querySelector("li button").click(); return plays();'),
            'A click on a step no longer plays the film.'
        );
    }

    // The probe restores play() and the address first, the page being shared by every scenario of the run
    private function film(string $probe): mixed
    {
        return $this->observe(
            '<article class="tutorial" id="item-1" data-controller="tutorial">
                <dialog data-tutorial-target="dialog" data-action="close->tutorial#closed">
                    <video data-tutorial-target="video"></video>
                    <ol><li data-tutorial-target="step" data-start="3"><button type="button" data-action="click->tutorial#seek">Step</button></li></ol>
                </dialog>
            </article>',
            ['tutorial' => 'tutorial'],
            'const plays = () => window.__plays;
             const result = await (async () => { ' . $probe . ' })();
             HTMLMediaElement.prototype.play = window.__play;
             root.querySelector("dialog").close();
             history.replaceState(null, "", window.location.pathname + window.location.search);

             return result;',
            [
                'before' => 'window.__plays = 0;
                     window.__play = window.__play || HTMLMediaElement.prototype.play;
                     HTMLMediaElement.prototype.play = function () { window.__plays++; return Promise.resolve(); };
                     history.replaceState(null, "", "#item-1");',
            ]
        );
    }
}
