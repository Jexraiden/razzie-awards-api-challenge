const tasks = [];
let nextId = 1;

export function createTask(title) {
  if (!title || !title.trim()) {
    throw new Error('title is required');
  }
  const task = { id: nextId++, title: title.trim(), createdAt: new Date() };
  tasks.push(task);
  return task;
}

export function listTasks() {
  return [...tasks];
}

export function clearTasks() {
  tasks.length = 0;
  nextId = 1;
}
