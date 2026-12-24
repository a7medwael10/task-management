<?php

test('the root url redirects to the task list', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('tasks.index'));
});
