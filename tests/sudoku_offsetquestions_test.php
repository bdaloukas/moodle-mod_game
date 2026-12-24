<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_game;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/game/sudoku/play.php');

/**
 * Tests for the question lookup shared by Sudoku and Hidden Picture.
 *
 * @package    mod_game
 * @category   test
 * @copyright  2026 ISB Bayern
 * @author     Thomas Schönlein
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::game_sudoku_compute_offsetquestions
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('game_sudoku_compute_offsetquestions')]
final class sudoku_offsetquestions_test extends \advanced_testcase {
    /**
     * Tests that the positions of a Hidden Picture attempt are found when its game kind is passed.
     */
    public function test_hiddenpicture_queries_are_found(): void {
        $this->resetAfterTest();
        $attemptid = $this->create_attempt_with_queries('hiddenpicture');
        $attempt = (object) ['id' => $attemptid];

        $offsetquestions = game_sudoku_compute_offsetquestions('glossary', $attempt, $numbers, $correctquestions, 'hiddenpicture');

        $this->assertSame([1, 2], array_keys($offsetquestions));
        $this->assertEquals(101, $offsetquestions[1]);
        $this->assertEquals(102, $offsetquestions[2]);
        $this->assertEquals([1 => 1], $correctquestions);
        $this->assertEquals(2, $numbers[102]);
    }

    /**
     * Tests that the default game kind only reads Sudoku queries and ignores Hidden Picture queries.
     */
    public function test_default_ignores_hiddenpicture_queries(): void {
        $this->resetAfterTest();
        $attemptid = $this->create_attempt_with_queries('hiddenpicture');
        $attempt = (object) ['id' => $attemptid];

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('no_questions', 'game'));
        game_sudoku_compute_offsetquestions('glossary', $attempt, $numbers, $correctquestions);
    }

    /**
     * Tests that a Sudoku attempt is still found without passing the game kind.
     */
    public function test_sudoku_queries_are_found_by_default(): void {
        $this->resetAfterTest();
        $attemptid = $this->create_attempt_with_queries('sudoku');
        $attempt = (object) ['id' => $attemptid];

        $offsetquestions = game_sudoku_compute_offsetquestions('glossary', $attempt, $numbers, $correctquestions);

        $this->assertSame([1, 2], array_keys($offsetquestions));
        $this->assertEquals([1 => 1], $correctquestions);
    }

    /**
     * Creates a game attempt with one main query and two numbered glossary queries.
     *
     * The query in position 1 is answered correctly, the query in position 2 is open.
     *
     * @param string $gamekind Game kind of the game and its queries.
     * @return int The id of the attempt.
     */
    private function create_attempt_with_queries(string $gamekind): int {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $game = $this->getDataGenerator()->create_module('game', [
            'course' => $course->id,
            'gamekind' => $gamekind,
            'sourcemodule' => 'glossary',
        ]);
        $attemptid = $DB->insert_record('game_attempts', (object) [
            'gameid' => $game->id,
            'userid' => $user->id,
            'timestart' => time(),
            'timefinish' => 0,
            'score' => 0,
        ]);

        $queries = [
            ['mycol' => 0, 'glossaryentryid' => 100, 'score' => 0],
            ['mycol' => 1, 'glossaryentryid' => 101, 'score' => 1],
            ['mycol' => 2, 'glossaryentryid' => 102, 'score' => 0],
        ];
        foreach ($queries as $query) {
            $DB->insert_record('game_queries', (object) [
                'attemptid' => $attemptid,
                'gameid' => $game->id,
                'userid' => $user->id,
                'gamekind' => $gamekind,
                'sourcemodule' => 'glossary',
                'mycol' => $query['mycol'],
                'glossaryentryid' => $query['glossaryentryid'],
                'score' => $query['score'],
            ]);
        }

        return $attemptid;
    }
}
