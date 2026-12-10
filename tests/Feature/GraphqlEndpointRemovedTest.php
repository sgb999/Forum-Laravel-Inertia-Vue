<?php

test('graphql endpoint is not served on GET', function () {
    $this->get('/graphql')->assertNotFound();
    $this->getJson('/graphql')->assertNotFound();
});

test('graphql endpoint is not served on POST', function () {
    $this->postJson('/graphql', ['query' => '{__typename}'])->assertNotFound();
});
