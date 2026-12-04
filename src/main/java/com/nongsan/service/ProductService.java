package com.nongsan.service;

import com.nongsan.dto.CategoryDto;
import com.nongsan.dto.FlashSaleDto;
import com.nongsan.dto.FlashSaleItemDto;
import com.nongsan.dto.ProductCardDto;
import com.nongsan.dto.ProductDetailDto;
import com.nongsan.dto.ReviewDto;
import com.nongsan.entity.*;
import com.nongsan.repository.*;
import com.nongsan.util.FlashSaleTime;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.PageRequest;
import org.springframework.data.domain.Pageable;
import org.springframework.data.domain.Sort;
import org.springframework.stereotype.Service;

import java.math.BigDecimal;
import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.List;
import java.util.Optional;

@Service
public class ProductService {

    @Autowired
    private ProductRepository nongSanRepository;

    @Autowired
    private CategoryRepository danhMucRepository;

    @Autowired
    private FlashSaleRepository flashSaleRepository;

    @Autowired
    private FlashSaleItemRepository chiTietFlashSaleRepository;

    @Autowired
    private ReviewRepository danhGiaRepository;

    public Page<ProductCardDto> getFilteredProducts(String search, Integer maDM, BigDecimal minGia, BigDecimal maxGia, int page, int size) {
        Pageable pageable = PageRequest.of(page, size, Sort.by("maNS").descending());
        String kw = (search != null && !search.trim().isEmpty()) ? search.trim() : null;
        return nongSanRepository.findFilteredProducts(kw, maDM, minGia, maxGia, pageable).map(this::toProductCardDto);
    }

    public Optional<ProductDetailDto> getProductById(Integer id) {
        return nongSanRepository.findByIdWithNongDanAndDanhMuc(id).map(this::toProductDetailDto);
    }

    public Optional<ProductDetailDto> getProductByName(String name) {
        Pageable pageable = PageRequest.of(0, 1, Sort.by("maNS").descending());
        String keyword = name != null ? name.trim() : null;
        return nongSanRepository.findFilteredProducts(keyword, null, null, null, pageable)
                .getContent()
                .stream()
                .findFirst()
                .map(this::toProductDetailDto);
    }

    public List<CategoryDto> getAllCategories() {
        return danhMucRepository.findAll().stream()
                .map(category -> new CategoryDto(category.getMaDM(), category.getTenDM(), category.getHinhAnh()))
                .toList();
    }

    public Optional<FlashSaleDto> getActiveFlashSale() {
        List<FlashSale> active = flashSaleRepository.findActiveFlashSalesWithItems(FlashSaleTime.now());
        return active.isEmpty() ? Optional.empty() : Optional.of(toFlashSaleDto(active.get(0)));
    }

    public List<FlashSaleItemDto> getFlashSaleItems(Integer maFS) {
        return chiTietFlashSaleRepository.findByMaFSWithNongSan(maFS).stream()
                .map(item -> new FlashSaleItemDto(
                        item.getGiaFlashSale(),
                        item.getSoLuongKhuyenMai(),
                        item.getDaBan(),
                        item.getNongSan().getMaNS(),
                        item.getNongSan().getTenNS(),
                        item.getNongSan().getAnhTrangChu(),
                        item.getNongSan().getGiaBan()
                ))
                .toList();
    }

    public List<ProductCardDto> getTopBestSellers(int limit) {
        Pageable pageable = PageRequest.of(0, limit);
        List<Integer> topIds = nongSanRepository.findTopBestSellerProductIds(pageable);
        List<Product> result = new ArrayList<>();
        if (!topIds.isEmpty()) {
            result = nongSanRepository.findAllByIdsWithNongDanAndDanhMuc(topIds);
        }
        if (result.isEmpty()) {
            result = nongSanRepository.findTopApproved(pageable);
        }
        return result.stream().map(this::toProductCardDto).toList();
    }

    public List<ReviewDto> getReviewsByProduct(Integer maNS) {
        return danhGiaRepository.findByMaNSOrderByNgayDGDesc(maNS).stream().map(this::toReviewDto).toList();
    }

    public Double getAverageRating(Integer maNS) {
        Double avg = danhGiaRepository.getAverageRatingByMaNS(maNS);
        return avg != null ? Math.round(avg * 10.0) / 10.0 : 5.0;
    }

    public long getReviewCount(Integer maNS) {
        return danhGiaRepository.countByMaNS(maNS);
    }

    private ProductCardDto toProductCardDto(Product product) {
        return new ProductCardDto(
                product.getMaNS(),
                product.getTenNS(),
                product.getHinhAnh(),
                product.getGiaBan(),
                product.getDonViTinh(),
                product.getDanhMuc() != null ? product.getDanhMuc().getTenDM() : null,
                getSellerName(product.getNongDan())
        );
    }

    private ProductDetailDto toProductDetailDto(Product product) {
        return new ProductDetailDto(
                product.getMaNS(),
                product.getTenNS(),
                product.getDisplayImage(),
                product.getGiaBan(),
                product.getDonViTinh(),
                product.getSoLuongTon(),
                product.getMoTa(),
                product.getTieuChuan(),
                getSellerName(product.getNongDan()),
                product.getNongDan() != null ? product.getNongDan().getDiaChi() : null
        );
    }

    private String getSellerName(AppUser seller) {
        if (seller == null) {
            return null;
        }
        return seller.getTenVuon() != null ? seller.getTenVuon() : seller.getHoTen();
    }

    private FlashSaleDto toFlashSaleDto(FlashSale flashSale) {
        return new FlashSaleDto(
                flashSale.getMaFS(),
                flashSale.getTenChuongTrinh(),
                flashSale.getThoiGianBatDau(),
                flashSale.getThoiGianKetThuc(),
                flashSale.getTrangThai()
        );
    }

    private ReviewDto toReviewDto(Review review) {
        return new ReviewDto(
                review.getMaDG(),
                review.getMaNS(),
                review.getSoSao(),
                review.getNoiDung(),
                review.getNgayDG(),
                review.getNguoiMua() != null ? review.getNguoiMua().getHoTen() : null
        );
    }
}
