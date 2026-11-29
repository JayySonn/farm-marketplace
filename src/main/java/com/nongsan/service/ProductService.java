package com.nongsan.service;

import com.nongsan.entity.*;
import com.nongsan.repository.*;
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
    private NongSanRepository nongSanRepository;

    @Autowired
    private DanhMucRepository danhMucRepository;

    @Autowired
    private FlashSaleRepository flashSaleRepository;

    @Autowired
    private ChiTietFlashSaleRepository chiTietFlashSaleRepository;

    @Autowired
    private DanhGiaRepository danhGiaRepository;

    public Page<NongSan> getFilteredProducts(String search, Integer maDM, BigDecimal minGia, BigDecimal maxGia, int page, int size) {
        Pageable pageable = PageRequest.of(page, size, Sort.by("maNS").descending());
        String kw = (search != null && !search.trim().isEmpty()) ? search.trim() : null;
        return nongSanRepository.findFilteredProducts(kw, maDM, minGia, maxGia, pageable);
    }

    public Optional<NongSan> getProductById(Integer id) {
        return nongSanRepository.findByIdWithNongDanAndDanhMuc(id);
    }

    public List<DanhMuc> getAllCategories() {
        return danhMucRepository.findAll();
    }

    public Optional<FlashSale> getActiveFlashSale() {
        List<FlashSale> active = flashSaleRepository.findActiveFlashSales(LocalDateTime.now());
        return active.isEmpty() ? Optional.empty() : Optional.of(active.get(0));
    }

    public List<ChiTietFlashSale> getFlashSaleItems(Integer maFS) {
        return chiTietFlashSaleRepository.findByMaFSWithNongSan(maFS);
    }

    public List<NongSan> getTopBestSellers(int limit) {
        Pageable pageable = PageRequest.of(0, limit);
        List<Integer> topIds = nongSanRepository.findTopBestSellerProductIds(pageable);
        List<NongSan> result = new ArrayList<>();
        if (!topIds.isEmpty()) {
            result = nongSanRepository.findAllById(topIds);
        }
        if (result.isEmpty()) {
            result = nongSanRepository.findTopApproved(pageable);
        }
        return result;
    }

    public List<DanhGia> getReviewsByProduct(Integer maNS) {
        return danhGiaRepository.findByMaNSOrderByNgayDGDesc(maNS);
    }

    public Double getAverageRating(Integer maNS) {
        Double avg = danhGiaRepository.getAverageRatingByMaNS(maNS);
        return avg != null ? Math.round(avg * 10.0) / 10.0 : 5.0;
    }

    public long getReviewCount(Integer maNS) {
        return danhGiaRepository.countByMaNS(maNS);
    }
}
