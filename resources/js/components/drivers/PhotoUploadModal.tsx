import React, { useState, useRef } from 'react';
import { router } from '@inertiajs/react';
import { SAPButton, SAPCard } from '@/components/sap';
import { Upload, X, Camera, Eye } from 'lucide-react';

interface PhotoUploadModalProps {
  isOpen: boolean;
  onClose: () => void;
  driverId: number;
  driverName: string;
  currentPhotoPath?: string;
}

export default function PhotoUploadModal({
  isOpen,
  onClose,
  driverId,
  driverName,
  currentPhotoPath,
}: PhotoUploadModalProps) {
  const [selectedFile, setSelectedFile] = useState<File | null>(null);
  const [previewUrl, setPreviewUrl] = useState<string | null>(null);
  const [uploading, setUploading] = useState(false);
  const fileInputRef = useRef<HTMLInputElement>(null);

  const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (file) {
      // Validate file type
      if (!file.type.startsWith('image/')) {
        alert('Please select an image file');
        return;
      }

      // Validate file size (2MB max)
      if (file.size > 2 * 1024 * 1024) {
        alert('File size must be less than 2MB');
        return;
      }

      setSelectedFile(file);
      
      // Create preview URL
      const url = URL.createObjectURL(file);
      setPreviewUrl(url);
    }
  };

  const handleUpload = () => {
    if (!selectedFile) return;

    setUploading(true);
    const formData = new FormData();
    formData.append('photo', selectedFile);

    router.post(`/transport/drivers/${driverId}/upload-photo`, formData, {
      onSuccess: () => {
        setUploading(false);
        onClose();
        // Refresh the page to show new photo
        router.reload();
      },
      onError: (errors) => {
        setUploading(false);
        console.error('Photo upload failed:', errors);
        alert('Failed to upload photo. Please try again.');
      }
    });
  };

  const handleClose = () => {
    if (previewUrl) {
      URL.revokeObjectURL(previewUrl);
    }
    setSelectedFile(null);
    setPreviewUrl(null);
    onClose();
  };

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
      <div className="bg-white rounded-lg max-w-md w-full max-h-[90vh] overflow-y-auto">
        <div className="flex items-center justify-between p-4 border-b">
          <h2 className="text-lg font-semibold">Upload Driver Photo</h2>
          <button
            onClick={handleClose}
            className="text-gray-400 hover:text-gray-600"
          >
            <X size={20} />
          </button>
        </div>

        <div className="p-4 space-y-4">
          {/* Current Photo */}
          {currentPhotoPath && !selectedFile && (
            <div>
              <h3 className="text-sm font-medium text-gray-700 mb-2">Current Photo</h3>
              <div className="flex items-center gap-4">
                <img
                  src={`/storage/${currentPhotoPath}`}
                  alt={`${driverName} current photo`}
                  className="w-20 h-20 object-cover rounded-lg border"
                  onError={(e) => {
                    const target = e.target as HTMLImageElement;
                    target.src = `https://ui-avatars.com/api/?name=${encodeURIComponent(driverName)}&size=80&background=0ea5e9&color=ffffff`;
                  }}
                />
                <SAPButton
                  variant="outline"
                  size="sm"
                  icon={<Eye size={16} />}
                  onClick={() => window.open(`/storage/${currentPhotoPath}`, '_blank')}
                >
                  View Full Size
                </SAPButton>
              </div>
            </div>
          )}

          {/* File Selection */}
          <div>
            <h3 className="text-sm font-medium text-gray-700 mb-2">
              {currentPhotoPath ? 'Upload New Photo' : 'Upload Photo'}
            </h3>
            
            {!selectedFile ? (
              <div
                className="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center cursor-pointer hover:border-gray-400 transition-colors"
                onClick={() => fileInputRef.current?.click()}
              >
                <Camera size={32} className="mx-auto text-gray-400 mb-2" />
                <p className="text-sm text-gray-600 mb-1">Click to select photo</p>
                <p className="text-xs text-gray-500">JPEG, PNG up to 2MB</p>
              </div>
            ) : (
              <div className="space-y-3">
                <div className="flex items-center gap-4">
                  <img
                    src={previewUrl!}
                    alt="Preview"
                    className="w-20 h-20 object-cover rounded-lg border"
                  />
                  <div className="flex-1">
                    <p className="text-sm font-medium">{selectedFile.name}</p>
                    <p className="text-xs text-gray-500">
                      {(selectedFile.size / 1024 / 1024).toFixed(2)} MB
                    </p>
                  </div>
                  <SAPButton
                    variant="outline"
                    size="sm"
                    onClick={() => {
                      if (previewUrl) URL.revokeObjectURL(previewUrl);
                      setSelectedFile(null);
                      setPreviewUrl(null);
                    }}
                  >
                    Remove
                  </SAPButton>
                </div>
                
                <SAPButton
                  variant="outline"
                  size="sm"
                  className="w-full"
                  onClick={() => fileInputRef.current?.click()}
                >
                  Choose Different Photo
                </SAPButton>
              </div>
            )}

            <input
              ref={fileInputRef}
              type="file"
              accept="image/jpeg,image/png,image/jpg"
              onChange={handleFileSelect}
              className="hidden"
            />
          </div>

          {/* Upload Guidelines */}
          <div className="bg-gray-50 rounded-lg p-3">
            <h4 className="text-sm font-medium text-gray-700 mb-1">Photo Guidelines</h4>
            <ul className="text-xs text-gray-600 space-y-1">
              <li>• Use a clear, recent passport-style photo</li>
              <li>• Face should be clearly visible and centered</li>
              <li>• Avoid sunglasses or hats</li>
              <li>• Maximum file size: 2MB</li>
              <li>• Supported formats: JPEG, PNG</li>
            </ul>
          </div>
        </div>

        {/* Actions */}
        <div className="flex gap-2 p-4 border-t">
          <SAPButton
            variant="secondary"
            onClick={handleClose}
            disabled={uploading}
            className="flex-1"
          >
            Cancel
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={handleUpload}
            disabled={!selectedFile || uploading}
            icon={<Upload size={16} />}
            className="flex-1"
          >
            {uploading ? 'Uploading...' : 'Upload Photo'}
          </SAPButton>
        </div>
      </div>
    </div>
  );
}