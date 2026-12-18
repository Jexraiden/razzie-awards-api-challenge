import { test, beforeEach } from 'node:test';
import assert from 'node:assert/strict';
import { createTask, listTasks, clearTasks } from '../src/tasks.js';

beforeEach(() => clearTasks());

test('creates a task with a trimmed title', () => {
  const task = createTask('  buy bread  ');
  assert.equal(task.title, 'buy bread');
  assert.equal(task.id, 1);
});

test('rejects an empty title', () => {
  assert.throws(() => createTask('   '), /title is required/);
});

test('lists created tasks', () => {
  createTask('a');
  createTask('b');
  assert.deepEqual(listTasks().map((task) => task.title), ['a', 'b']);
});
