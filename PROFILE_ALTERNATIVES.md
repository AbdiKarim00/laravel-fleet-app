# Profile Modal Alternatives

## Alternative 1: Separate Routes and Sequential Submission (IMPLEMENTED)

**How it works:**
- Profile data (name, email, phone, etc.) submitted via PUT to `/profile`
- Avatar uploaded separately via POST to `/profile/avatar`
- Sequential: profile data first, then avatar if changed

**Pros:**
- Clean separation of concerns
- No routing conflicts
- Standard HTTP methods
- Easy to debug and maintain

**Cons:**
- Two separate requests
- Slightly more complex logic

**Routes Added:**
```php
Route::put('/', [ProfileController::class, 'update'])->name('update');
Route::post('/avatar', [ProfileController::class, 'updateAvatar'])->name('avatar.update');
```

## Alternative 2: Instant Avatar Upload with Preview

**How it works:**
- Avatar uploads immediately when selected (before form submission)
- Profile form only handles text fields
- Real-time feedback and preview

**Implementation:**
```tsx
const handleAvatarChange = (e: React.ChangeEvent<HTMLInputElement>) => {
  const file = e.target.files?.[0];
  if (file) {
    setAvatarUploading(true);
    const formData = new FormData();
    formData.append('avatar', file);

    router.post('/profile/avatar', formData, {
      onSuccess: (response) => {
        setAvatarPreview(response.props.user.avatar);
        setAvatarUploading(false);
      },
      onError: () => {
        setAvatarUploading(false);
      }
    });
  }
};
```

**Pros:**
- Instant feedback
- Single form submission for profile data
- Better UX with immediate avatar update

**Cons:**
- Avatar uploaded even if user cancels
- Need cleanup for abandoned uploads

## Recommendation

**Alternative 1** is implemented and recommended because:
- More predictable behavior
- Better error handling
- User has full control over when changes are saved
- Follows standard form submission patterns