# Enhanced Empty States — P2.4

## Overview

Improved empty states with illustrations, clear messaging, and actionable CTAs for better user experience.

## Empty State Types

### 1. **No Data**
- Used when a list/collection is empty
- Illustration: Empty inbox/folder
- Message: "No [items] yet"
- CTA: "Create your first [item]"

### 2. **No Results**
- Used when search/filter returns no results
- Illustration: Magnifying glass
- Message: "No results found"
- CTA: "Clear filters" or "Try different search"

### 3. **Error**
- Used when data failed to load
- Illustration: Warning icon
- Message: "Something went wrong"
- CTA: "Try again" or "Contact support"

### 4. **Coming Soon**
- Used for features not yet available
- Illustration: Clock/timer
- Message: "Coming soon"
- CTA: "Notify me" or "Learn more"

### 5. **Default**
- Generic empty state
- Illustration: Smiley face
- Message: Custom title
- CTA: Optional

## Usage

### Basic Empty State

```blade
<x-empty-state
    type="no-data"
    title="No campaigns yet"
    description="Create your first campaign to start engaging with your audience."
    action-label="Create Campaign"
    action-url="/campaigns/create"
/>
```

### With Custom Icon

```blade
<x-empty-state
    title="No contacts"
    description="Import your contacts to start sending campaigns."
    action-label="Import Contacts"
    action-callback="openImportModal()"
>
    <x-slot:icon>
        <svg class="w-32 h-32 text-indigo-300">...</svg>
    </x-slot:icon>
</x-empty-state>
```

### With Secondary Actions

```blade
<x-empty-state
    type="no-results"
    title="No results found"
    description="Try adjusting your search or filters."
>
    <x-slot:actions>
        <button onclick="clearFilters()" class="btn-secondary">
            Clear Filters
        </button>
        <button onclick="showAdvancedSearch()" class="btn-ghost">
            Advanced Search
        </button>
    </x-slot:actions>
</x-empty-state>
```

### With Help Text

```blade
<x-empty-state
    type="coming-soon"
    title="Advanced Analytics"
    description="This feature is coming soon. We're working hard to bring you powerful insights."
>
    <x-slot:help>
        Expected launch: Q1 2027
    </x-slot:help>
</x-empty-state>
```

## Design Principles

### 1. **Clear Messaging**
- Concise, actionable titles
- Helpful descriptions
- Avoid jargon

### 2. **Visual Hierarchy**
- Large illustration (128px)
- Prominent title (20px, bold)
- Clear description (16px)
- Actionable CTA button

### 3. **Actionable CTAs**
- Primary action (filled button)
- Secondary actions (outline/ghost buttons)
- Clear, action-oriented labels

### 4. **Consistent Styling**
- Centered layout
- Consistent spacing
- Dark mode support
- Responsive design

## Illustration Guidelines

### Size
- Desktop: 128px × 128px
- Mobile: 96px × 96px

### Style
- Line art or flat design
- Single color (slate/indigo)
- Simple, recognizable shapes
- Not too detailed

### Color
- Default: Slate-300 (light) / Slate-600 (dark)
- Error: Rose-300 (light) / Rose-600 (dark)
- Coming Soon: Indigo-300 (light) / Indigo-600 (dark)

## Best Practices

### ✅ Do
- Use clear, actionable language
- Provide helpful descriptions
- Include relevant CTAs
- Test on mobile devices
- Support dark mode
- Keep illustrations simple

### ❌ Don't
- Use vague messaging
- Include too much text
- Hide the CTA
- Forget dark mode
- Use complex illustrations
- Make users guess what to do

## Examples

### Campaigns Empty State

```blade
<x-empty-state
    type="no-data"
    title="No campaigns yet"
    description="Create your first campaign to start engaging with your audience. Campaigns help you send targeted emails to your contacts."
    action-label="Create Your First Campaign"
    action-url="/campaigns/create"
>
    <x-slot:help>
        Need help? <a href="/docs/campaigns" class="text-indigo-600 hover:underline">View documentation</a>
    </x-slot:help>
</x-empty-state>
```

### Contacts Empty State

```blade
<x-empty-state
    type="no-data"
    title="No contacts yet"
    description="Import your contacts to start sending campaigns. You can import from CSV, connect via API, or add contacts manually."
    action-label="Import Contacts"
    action-callback="openImportModal()"
>
    <x-slot:actions>
        <button onclick="showAPIDocs()" class="btn-ghost">
            View API Docs
        </button>
    </x-slot:actions>
</x-empty-state>
```

### Search Empty State

```blade
<x-empty-state
    type="no-results"
    title="No results found"
    description="We couldn't find any matches for your search. Try adjusting your filters or using different keywords."
>
    <x-slot:actions>
        <button onclick="clearFilters()" class="btn-secondary">
            Clear All Filters
        </button>
        <button onclick="showSearchTips()" class="btn-ghost">
            Search Tips
        </button>
    </x-slot:actions>
</x-empty-state>
```

## P2.4 Status: ✅ COMPLETE

Enhanced empty states implemented:
- ✅ 5 empty state types
- ✅ Illustration support
- ✅ Custom icon support
- ✅ Actionable CTAs
- ✅ Secondary actions
- ✅ Help text
- ✅ Dark mode support
- ✅ Responsive design
- ✅ Accessibility support