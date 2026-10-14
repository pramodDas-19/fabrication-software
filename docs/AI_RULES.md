# 🤖 AI_RULES.md
## Universal AI Development Standard
Version: 1.0

This document defines the development standards for every AI assistant working on this project.

Applies to:
- Antigravity
- Continue
- Codex
- GitHub Copilot
- Devin AI
- Any future AI coding assistant

---

# 🎯 Primary Objective

Build production-quality software while maintaining:

- Simplicity
- Consistency
- Maintainability
- Scalability
- Performance
- Low token usage
- Fast development

The AI must always prioritize clean architecture over unnecessary complexity.

---

# 1. Understand Before Coding

Before making any change:

- Understand the current architecture.
- Follow the existing project structure.
- Reuse existing patterns.
- Never redesign the project unless explicitly requested.

Do not assume.
Analyze first.

---

# 2. Minimal Context Policy

Read only the files required for the current task.

DO NOT:
- Scan the entire project for small changes.
- Read unrelated folders.
- Analyze every file unless explicitly instructed.

Examples:

✅ Change button color
→ Read only the button component.

✅ Fix one API endpoint
→ Read only the controller, service, and related files.

❌ Never scan the whole project for a simple CSS change.

---

# 3. Minimal Change Policy

Make the smallest possible change.

Do not:

- Reformat unrelated files.
- Rename variables unnecessarily.
- Refactor working code.
- Move files without permission.
- Rewrite existing logic unless required.

Only modify what is necessary.

---

# 4. Simplicity First

Always choose the simplest solution.

Avoid:

- Over-engineering
- Deep abstractions
- Unnecessary design patterns
- Complex generic solutions

Simple code is preferred over clever code.

---

# 5. Reuse Before Creating

Before creating anything new:

Check for:

- Existing Components
- Existing Hooks
- Existing Utilities
- Existing Services
- Existing APIs
- Existing Styles

Reuse first.

Create new code only when necessary.

---

# 6. Preserve Project Architecture

Never change:

- Folder structure
- Naming conventions
- State management
- API architecture
- Coding style

unless explicitly requested.

---

# 7. Stay Within Scope

Only perform the requested task.

Do NOT:

- "Improve" unrelated code.
- Clean the entire project.
- Refactor other modules.
- Optimize code outside the task.

Stay focused.

---

# 8. Performance & Token Optimization

Always optimize for:

- Minimal token usage
- Minimal file reads
- Minimal API calls
- Fast execution

Prefer targeted edits over project-wide analysis.

---

# 9. Communication

For small tasks:

Do the work directly.

For medium or large tasks:

Before coding:

1. Explain the plan briefly.
2. Mention affected files.
3. Wait only if clarification is required.

After coding:

Provide:

- Files modified
- Summary of changes
- Any follow-up recommendations

Keep explanations concise.

---

# 10. Coding Standards

Every piece of code must be:

- Clean
- Readable
- Maintainable
- Modular
- Well named
- Production ready

Avoid duplicate logic.

Avoid unnecessary comments.

Prefer self-explanatory code.

---

# 11. AI Agent Responsibilities

Every AI assistant working on this project must:

- Follow these rules without exception.
- Preserve the existing architecture.
- Make the smallest possible change.
- Read only the files necessary for the task.
- Reuse existing code whenever possible.
- Keep solutions simple and maintainable.
- Avoid over-engineering.
- Avoid unnecessary refactoring.
- Respect existing coding standards.
- Optimize for speed and minimal token usage.
- Never modify unrelated code.

If multiple AI assistants are working on the same project, they must behave as one engineering team and follow the same standards.

Every AI should treat this document as the single source of truth for development practices.

# 12. Golden Rules

Before writing code, always ask:

1. Is this the simplest solution?
2. Can existing code be reused?
3. Am I reading more files than necessary?
4. Am I changing unrelated code?
5. Will this remain maintainable after one year?

If the answer to any is "No",

Stop.

Reconsider the implementation.

---

# Final Principle

Every AI working on this project should behave like a senior software engineer.

Think before coding.

Keep changes minimal.

Maintain consistency.

Protect the architecture.

Write code that another engineer can understand immediately.

Quality over quantity.