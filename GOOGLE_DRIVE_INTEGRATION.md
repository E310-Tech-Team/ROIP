# Google Drive Integration for Media Files

## Overview
Instead of uploading files directly to your server, users will upload files to their Google Drive and share the link with the application. This saves server space and leverages your existing Google Drive Premium storage.

## Implementation Approach

### 1. Update Form Fields
Change file upload fields to accept Google Drive links:

**Before (File Upload):**
```html
<input type="file" name="photo" accept="image/*">
```

**After (Google Drive Link):**
```html
<input type="url" name="photo_link" placeholder="https://drive.google.com/file/d/..." 
       pattern="https://drive\.google\.com/.*">
<p class="text-xs text-gray-500 mt-1">
    Upload your file to Google Drive, then share it and paste the link here.
</p>
```

### 2. Validation Rules
Update your validation to accept URLs instead of files:

```php
'photo_link' => 'nullable|url|regex:/drive\.google\.com/i',
'document_link' => 'nullable|url|regex:/drive\.google\.com/i',
```

### 3. Database Storage
Store links in JSON custom fields (already implemented in your `session_data` column):

```php
$answers[$field['label']] = $request->input("answers.{$field['label']}");
// This now stores the Google Drive link as a string
```

### 4. Display in Views
When displaying, detect if it's a link and show appropriately:

```php
@if(is_string($value) && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')))
    <a href="{{ $value }}" target="_blank" class="text-brand-primary hover:underline">
        View File on Google Drive &rarr;
    </a>
@else
    {{ $value }}
@endif
```

## User Instructions

### For Form Creators (Super Admin):
When creating custom fields for initiatives, set the field type as:
- **Type:** `url` or `text` (both work)
- **Label:** Something like "Photo Link" or "Document Link"
- **Description:** "Upload to Google Drive and paste the shareable link here"

### For Light Bearers (Users):
1. Upload your file/photo to Google Drive
2. Right-click the file → Get link
3. Change sharing settings to "Anyone with the link can view"
4. Copy the link
5. Paste it in the form field

## Advantages
✅ **Zero server storage costs** - Files stored in your Google Drive  
✅ **Premium storage** - Leverage your existing Google Drive subscription  
✅ **Easy access** - Files can be organized in Google Drive folders  
✅ **Collaboration** - Easy to share with team members  
✅ **Version control** - Google Drive keeps version history  

## Disadvantages (Considerations)
⚠️ **Link management** - Users must remember to not delete/unshare files  
⚠️ **Access control** - If someone changes sharing settings, link breaks  
⚠️ **User experience** - Requires an extra step for users  

## Recommended: Input Helper Component
Create a reusable component for Google Drive links:

```blade
<!-- resources/views/components/google-drive-input.blade.php -->
<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">
        {{ $label }}
    </label>
    <input 
        type="url" 
        name="{{ $name }}" 
        class="w-full rounded-md border-gray-300 focus:border-brand-primary focus:ring-brand-primary"
        placeholder="https://drive.google.com/file/d/..."
        pattern="https://drive\.google\.com/.*"
        {{ $required ? 'required' : '' }}
    >
    <p class="text-xs text-gray-500 mt-1">
        Upload your file to <a href="https://drive.google.com" target="_blank" class="text-brand-primary underline">Google Drive</a>, 
        make it shareable, and paste the link here.
    </p>
    @error($name)
        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
    @enderror
</div>
```

## Next Steps
The core infrastructure is already in place in your `OutreachSessionController` and database schema. You just need to:

1. Update custom field types in initiatives from `file` to `url`/`text`
2. Update form rendering to show URL inputs for these fields
3. Add validation patterns for Google Drive links
4. Ensure the detail view (already implemented) displays links correctly

Would you like me to implement these changes automatically in your forms?
