
from PIL import Image
import os

def generate_icons(source_path, output_dir):
    # 浏览器插件需要的图标尺寸
    sizes = [16, 48, 128, 512]
    
    try:
        # 打开源图片
        with Image.open(source_path) as img:
            # 确保图片是 RGBA 格式（支持透明）
            if img.mode != 'RGBA':
                img = img.convert('RGBA')
            
            print(f"源图片尺寸: {img.size}")
            
            # 为每个尺寸生成图标
            for size in sizes:
                # 等比例缩放
                img_resized = img.resize((size, size), Image.Resampling.LANCZOS)
                
                # 保存图标
                output_path = os.path.join(output_dir, f'icon{size}.png')
                img_resized.save(output_path, 'PNG')
                print("Generated:", output_path)
        
        print("\nIcons generated successfully!")
        
    except Exception as e:
        print("Error generating icons:", str(e))

if __name__ == '__main__':
    # 源图片路径
    source_path = os.path.join(os.path.dirname(__file__), '..', 'public', 'icons', 'logo.png')
    
    # 输出目录
    output_dir = os.path.join(os.path.dirname(__file__), '..', 'public', 'icons')
    
    # 确保输出目录存在
    os.makedirs(output_dir, exist_ok=True)
    
    print("Source image:", source_path)
    print("Output directory:", output_dir)
    print()
    
    generate_icons(source_path, output_dir)
